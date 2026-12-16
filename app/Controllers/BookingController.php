<?php
namespace App\Controllers;

use App\Core\ActivityLog;
use App\Core\Auth;
use App\Core\Controller;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Numbering;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Settings;
use App\Core\Validator;
use App\Services\DocumentCalculator;

/**
 * Tour bookings: one client taking one trip.
 *
 * The transactional record the business runs on — which package (or a
 * bespoke arrangement), on what dates, for how many people, at what
 * price, where it has got to, and who is travelling. The invoice for a
 * booking is an ordinary document linked by document_id; this module
 * does not duplicate any billing.
 */
class BookingController extends Controller
{
    /** The pipeline a booking moves along, and the word for each state. */
    public const STATUSES = [
        'enquiry'      => 'Enquiry',
        'confirmed'    => 'Confirmed',
        'deposit_paid' => 'Deposit paid',
        'paid'         => 'Paid in full',
        'travelling'   => 'Travelling',
        'completed'    => 'Completed',
        'cancelled'    => 'Cancelled',
    ];

    public const TRAVELLER_TYPES = [
        'adult'  => 'Adult',
        'child'  => 'Child',
        'infant' => 'Infant',
    ];

    public function index(Request $request): void
    {
        $search = (string) $request->query('q', '');
        $status = (string) $request->query('status', '');
        $when   = (string) $request->query('when', '');

        $where  = ['1=1'];
        $params = [];

        if ($search !== '') {
            $where[] = '(b.reference LIKE :q OR b.title LIKE :q2 OR b.destination LIKE :q3 OR c.name LIKE :q4)';
            $params['q'] = $params['q2'] = $params['q3'] = $params['q4'] = '%' . $search . '%';
        }

        if (isset(self::STATUSES[$status])) {
            $where[] = 'b.status = :status';
            $params['status'] = $status;
        }

        if ($when === 'upcoming') {
            $where[] = 'b.start_date >= CURDATE()';
        } elseif ($when === 'past') {
            $where[] = 'b.start_date < CURDATE()';
        }

        $clause = implode(' AND ', $where);

        $total = (int) Database::scalar(
            "SELECT COUNT(*) FROM bookings b JOIN clients c ON c.id = b.client_id WHERE {$clause}",
            $params,
            0
        );

        $pager = $this->paginate($total, 25);

        $bookings = Database::all(
            "SELECT b.*, c.name AS client_name,
                    (SELECT COUNT(*) FROM booking_travellers t WHERE t.booking_id = b.id) AS traveller_count
               FROM bookings b
               JOIN clients c ON c.id = b.client_id
              WHERE {$clause}
           ORDER BY (b.start_date IS NULL), b.start_date ASC, b.id DESC
              LIMIT {$pager['perPage']} OFFSET {$pager['offset']}",
            $params
        );

        $stats = Database::first(
            "SELECT
                COUNT(*) AS total,
                SUM(CASE WHEN status NOT IN ('completed','cancelled') THEN 1 ELSE 0 END) AS open,
                SUM(CASE WHEN status NOT IN ('completed','cancelled')
                          AND start_date IS NOT NULL
                          AND start_date BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                         THEN 1 ELSE 0 END) AS soon
               FROM bookings"
        );

        $this->view('bookings/index', [
            'title'    => 'Bookings',
            'bookings' => $bookings,
            'stats'    => $stats,
            'statuses' => self::STATUSES,
            'pager'    => $pager,
            'filters'  => compact('search', 'status', 'when'),
        ]);
    }

    public function create(Request $request): void
    {
        $this->authorize('bookings.manage');

        $this->view('bookings/form', [
            'title'      => 'New booking',
            'booking'    => null,
            'clients'    => $this->activeClients(),
            'packages'   => $this->activePackages(),
            'statuses'   => self::STATUSES,
            'presetClient'  => (int) $request->query('client_id', 0),
            'presetPackage' => (int) $request->query('package_id', 0),
        ]);
    }

    public function store(Request $request): void
    {
        $this->authorize('bookings.manage');

        $data                = $this->validated($request, null);
        $data['reference']   = Numbering::next('booking');
        $data['created_by']  = Auth::id();

        $id = Database::insert('bookings', $data);

        ActivityLog::record('booking_created', 'booking', $id,
            'Created booking ' . $data['reference'] . ' — ' . $data['title']);

        Session::success('Booking ' . $data['reference'] . ' created.');
        Response::to('/bookings/' . $id);
    }

    public function show(Request $request): void
    {
        $booking = $this->findOrFail($request->paramInt('id'));

        $client = Database::first(
            'SELECT id, name, email, phone FROM clients WHERE id = :id',
            ['id' => $booking['client_id']]
        );

        $package = $booking['package_id']
            ? Database::first('SELECT id, code, name FROM tour_packages WHERE id = :id', ['id' => $booking['package_id']])
            : null;

        $travellers = Database::all(
            'SELECT * FROM booking_travellers WHERE booking_id = :id ORDER BY is_lead DESC, sort_order, id',
            ['id' => $booking['id']]
        );

        $invoice = $booking['document_id']
            ? Database::first(
                "SELECT id, doc_number, status, total, balance FROM documents WHERE id = :id AND doc_type = 'invoice'",
                ['id' => $booking['document_id']]
              )
            : null;

        $this->view('bookings/show', [
            'title'           => $booking['reference'],
            'booking'         => $booking,
            'client'          => $client,
            'package'         => $package,
            'travellers'      => $travellers,
            'invoice'         => $invoice,
            'statuses'        => self::STATUSES,
            'travellerTypes'  => self::TRAVELLER_TYPES,
        ]);
    }

    /**
     * The printable booking voucher — the confirmation handed or emailed
     * to the traveller. Rendered on the print layout, so the browser's
     * "Save as PDF" turns it into a document; no PDF library is bundled,
     * the same approach the invoices use.
     *
     * A read, so bookings.view is enough — anyone who may see the booking
     * may print its voucher.
     */
    public function voucher(Request $request): void
    {
        $booking = $this->findOrFail($request->paramInt('id'));

        $client = Database::first(
            'SELECT id, name, contact_person, email, phone, address, city
               FROM clients WHERE id = :id',
            ['id' => $booking['client_id']]
        );

        $package = $booking['package_id']
            ? Database::first(
                'SELECT id, name, code, summary, inclusions, exclusions FROM tour_packages WHERE id = :id',
                ['id' => $booking['package_id']]
              )
            : null;

        // The package's day-by-day plan, if it has one. Guarded: the
        // itinerary table arrives in its own migration.
        $itinerary = [];
        if ($package) {
            try {
                $itinerary = Database::all(
                    'SELECT day_number, title, description, overnight, meals
                       FROM tour_itinerary_items
                      WHERE package_id = :id
                   ORDER BY sort_order, day_number, id',
                    ['id' => $package['id']]
                );
            } catch (\Throwable) {
                $itinerary = [];
            }
        }

        $travellers = Database::all(
            'SELECT * FROM booking_travellers WHERE booking_id = :id ORDER BY is_lead DESC, sort_order, id',
            ['id' => $booking['id']]
        );

        $invoice = $booking['document_id']
            ? Database::first(
                "SELECT doc_number, status, total, amount_paid, balance
                   FROM documents WHERE id = :id AND doc_type = 'invoice'",
                ['id' => $booking['document_id']]
              )
            : null;

        $this->view('bookings/voucher', [
            'title'          => 'Voucher ' . $booking['reference'],
            'booking'        => $booking,
            'client'         => $client,
            'package'        => $package,
            'itinerary'      => $itinerary,
            'travellers'     => $travellers,
            'invoice'        => $invoice,
            'company'        => Settings::company(),
            'statuses'       => self::STATUSES,
            'travellerTypes' => self::TRAVELLER_TYPES,
            'autoPrint'      => $request->query('auto') === '1',
        ], 'print');
    }

    public function edit(Request $request): void
    {
        $this->authorize('bookings.manage');

        $booking = $this->findOrFail($request->paramInt('id'));

        $this->view('bookings/form', [
            'title'         => 'Edit ' . $booking['reference'],
            'booking'       => $booking,
            'clients'       => $this->activeClients(),
            'packages'      => $this->activePackages(),
            'statuses'      => self::STATUSES,
            'presetClient'  => 0,
            'presetPackage' => 0,
        ]);
    }

    public function update(Request $request): void
    {
        $this->authorize('bookings.manage');

        $booking = $this->findOrFail($request->paramInt('id'));
        $data    = $this->validated($request, (int) $booking['id']);

        Database::update('bookings', $data, ['id' => $booking['id']]);

        ActivityLog::record('booking_updated', 'booking', (int) $booking['id'],
            'Updated booking ' . $booking['reference']);

        Session::success('Booking updated.');
        Response::to('/bookings/' . $booking['id']);
    }

    /** Move a booking along the pipeline. */
    public function setStatus(Request $request): void
    {
        $this->authorize('bookings.manage');

        $booking = $this->findOrFail($request->paramInt('id'));
        $status  = (string) $request->input('status', '');

        if (!isset(self::STATUSES[$status])) {
            Session::error('That is not a booking status.');
            Response::to('/bookings/' . $booking['id']);
        }

        if ($status === $booking['status']) {
            Response::to('/bookings/' . $booking['id']);
        }

        Database::update('bookings', ['status' => $status], ['id' => $booking['id']]);

        ActivityLog::record('booking_status', 'booking', (int) $booking['id'],
            $booking['reference'] . ' moved to ' . self::STATUSES[$status]);

        Session::success('Booking marked as "' . self::STATUSES[$status] . '".');
        Response::to('/bookings/' . $booking['id']);
    }

    /**
     * Raise an invoice for this booking.
     *
     * One line for the trip, at the price the client already agreed on the
     * booking. VAT is treated as inclusive of that price, so the invoice
     * total is exactly the agreed figure — a client is never billed a
     * number they did not see. The full invoice editor stays available if
     * the trip is zero-rated or exempt and the treatment needs changing.
     *
     * The invoice is an ordinary document; once it exists, the booking
     * page reads paid-versus-outstanding straight off it, and payments go
     * through the normal payments and M-Pesa flow.
     */
    public function raiseInvoice(Request $request): void
    {
        $this->authorize('documents.manage');

        $booking = $this->findOrFail($request->paramInt('id'));

        // Already invoiced? Send them to it rather than raise a second.
        if ($booking['document_id']) {
            $existing = Database::first(
                "SELECT id, doc_number FROM documents
                  WHERE id = :id AND doc_type = 'invoice' AND status <> 'cancelled'",
                ['id' => $booking['document_id']]
            );

            if ($existing) {
                Session::warning('This booking is already invoiced as ' . $existing['doc_number'] . '.');
                Response::to('/invoices/' . $existing['id']);
            }
        }

        if ($booking['status'] === 'cancelled') {
            Session::error('This booking is cancelled, so it cannot be invoiced.');
            Response::to('/bookings/' . $booking['id']);
        }

        $total = (float) $booking['total_amount'];

        if ($total <= 0.009) {
            Session::error('Set a total price on the booking before raising an invoice.');
            Response::to('/bookings/' . $booking['id']);
        }

        // A single line for the trip. Inclusive VAT at the house rate keeps
        // the document total equal to the agreed price; the tax shown is
        // the portion backed out of it.
        $line = [
            'quantity'   => 1.0,
            'unit_price' => $total,
            'tax_type'   => 'B',
        ];

        $totals  = DocumentCalculator::compute([$line], 'none', 0.0, 'inclusive', Settings::vatRate());
        $dueDays = Settings::int('invoice_due_days', 14);

        $description = $booking['title'];
        if ($booking['destination']) {
            $description .= ' — ' . $booking['destination'];
        }
        $pax = (int) $booking['pax_adults'] + (int) $booking['pax_children'];
        $description .= ' (' . $pax . ' traveller' . ($pax === 1 ? '' : 's')
                      . ', ref ' . $booking['reference'] . ')';

        $invoiceId = Database::transaction(function () use ($booking, $totals, $dueDays, $description, $total) {
            $invoiceId = Database::insert('documents', [
                'doc_type'        => 'invoice',
                'doc_number'      => Numbering::next('invoice'),
                'client_id'       => (int) $booking['client_id'],
                'title'           => $booking['title'],
                'issue_date'      => date('Y-m-d'),
                'due_date'        => date('Y-m-d', strtotime("+{$dueDays} days")),
                'status'          => 'unpaid',
                'currency'        => $booking['currency'],
                'subtotal'        => $totals['subtotal'],
                'discount_type'   => 'none',
                'discount_value'  => 0,
                'discount_amount' => 0,
                'vat_mode'        => 'inclusive',
                'vat_rate'        => Settings::vatRate(),
                'vat_amount'      => $totals['vat_amount'],
                'total'           => $totals['total'],
                'amount_paid'     => 0,
                'balance'         => $totals['total'],
                'notes'           => 'Raised from booking ' . $booking['reference'] . '.',
                'terms'           => Settings::get('invoice_terms', ''),
                'created_by'      => Auth::id(),
            ]);

            Database::insert('document_items', [
                'document_id' => $invoiceId,
                'item_type'   => 'custom',
                'ref_id'      => null,
                'description' => mb_substr($description, 0, 500),
                'quantity'    => 1,
                'unit'        => null,
                'unit_price'  => $total,
                'line_total'  => $totals['lines'][0],
                'tax_type'    => 'B',
                'tax_amount'  => $totals['line_tax'][0] ?? 0,
                'etims_code'  => null,
                'sort_order'  => 0,
            ]);

            Database::update('bookings', ['document_id' => $invoiceId], ['id' => $booking['id']]);

            return $invoiceId;
        });

        ActivityLog::record('booking_invoiced', 'booking', (int) $booking['id'],
            'Raised an invoice for booking ' . $booking['reference']);

        Session::success('Invoice raised for ' . $booking['reference']
            . '. Review it, then send it to the client.');
        Response::to('/invoices/' . $invoiceId);
    }

    public function destroy(Request $request): void
    {
        $this->authorize('bookings.manage');

        $booking = $this->findOrFail($request->paramInt('id'));

        Database::delete('bookings', ['id' => $booking['id']]);

        ActivityLog::record('booking_deleted', 'booking', (int) $booking['id'],
            'Deleted booking ' . $booking['reference']);

        Session::success('Booking ' . $booking['reference'] . ' deleted.');
        Response::to('/bookings');
    }

    // -- Travellers ----------------------------------------------------

    public function addTraveller(Request $request): void
    {
        $this->authorize('bookings.manage');

        $booking = $this->findOrFail($request->paramInt('id'));

        $name = trim((string) $request->input('full_name'));

        if ($name === '') {
            Session::error('A traveller needs a name.');
            Response::to('/bookings/' . $booking['id']);
        }

        $type = (string) $request->input('traveller_type', 'adult');
        if (!isset(self::TRAVELLER_TYPES[$type])) {
            $type = 'adult';
        }

        // The first person added, or one explicitly marked, becomes the
        // lead — and there is only ever one, so marking a new lead clears
        // any previous one.
        $existing = (int) Database::scalar(
            'SELECT COUNT(*) FROM booking_travellers WHERE booking_id = :id',
            ['id' => $booking['id']],
            0
        );
        $lead = $request->bool('is_lead') || $existing === 0;

        if ($lead) {
            Database::run('UPDATE booking_travellers SET is_lead = 0 WHERE booking_id = :id',
                ['id' => $booking['id']]);
        }

        $dob = $this->cleanDate((string) $request->input('date_of_birth'));

        Database::insert('booking_travellers', [
            'booking_id'      => (int) $booking['id'],
            'full_name'       => mb_substr($name, 0, 160),
            'traveller_type'  => $type,
            'is_lead'         => $lead ? 1 : 0,
            'passport_number' => trim((string) $request->input('passport_number')) ?: null,
            'nationality'     => trim((string) $request->input('nationality')) ?: null,
            'date_of_birth'   => $dob,
            'notes'           => trim((string) $request->input('notes')) ?: null,
            'sort_order'      => $existing,
        ]);

        ActivityLog::record('booking_traveller_added', 'booking', (int) $booking['id'],
            'Added traveller ' . $name . ' to ' . $booking['reference']);

        Session::success($name . ' added to the manifest.');
        Response::to('/bookings/' . $booking['id']);
    }

    public function removeTraveller(Request $request): void
    {
        $this->authorize('bookings.manage');

        $booking = $this->findOrFail($request->paramInt('id'));

        // Scoped to this booking, so an id from another one is simply not
        // found rather than removed.
        Database::run(
            'DELETE FROM booking_travellers WHERE id = :tid AND booking_id = :bid',
            ['tid' => $request->paramInt('travellerId'), 'bid' => $booking['id']]
        );

        Session::success('Traveller removed from the manifest.');
        Response::to('/bookings/' . $booking['id']);
    }

    // -- Internals -----------------------------------------------------

    private function validated(Request $request, ?int $ignoreId): array
    {
        $v = new Validator($request->all());
        $v->require('client_id', 'Client')
          ->exists('client_id', 'clients', 'client')
          ->maxLen('title', 200, 'Title')
          ->maxLen('destination', 180, 'Destination')
          ->in('status', array_keys(self::STATUSES), 'Status')
          ->numeric('total_amount', 'Total')
          ->min('total_amount', 0, 'Total')
          ->numeric('deposit_amount', 'Deposit')
          ->min('deposit_amount', 0, 'Deposit');

        if ($request->input('package_id')) {
            $v->exists('package_id', 'tour_packages', 'package');
        }

        if ($v->fails()) {
            $v->redirectBack($ignoreId ? "/bookings/{$ignoreId}/edit" : '/bookings/create');
        }

        $packageId = $request->int('package_id') ?: null;

        // A package can fill in the blanks: its name and destination when
        // the operator left them empty, so a booking straight off the
        // catalogue needs almost nothing typed.
        $package = $packageId
            ? Database::first('SELECT name, destination, currency FROM tour_packages WHERE id = :id', ['id' => $packageId])
            : null;

        $title = trim((string) $request->input('title'));
        if ($title === '') {
            $title = $package['name'] ?? 'Booking';
        }

        $destination = trim((string) $request->input('destination'));
        if ($destination === '' && $package) {
            $destination = (string) ($package['destination'] ?? '');
        }

        $start = $this->cleanDate((string) $request->input('start_date'));
        $end   = $this->cleanDate((string) $request->input('end_date'));

        // An end before the start is a typo, not a trip; drop it rather
        // than store a backwards range.
        if ($start !== null && $end !== null && $end < $start) {
            $end = null;
        }

        $total   = $request->decimal('total_amount');
        $deposit = min($request->decimal('deposit_amount'), $total);

        $currency = strtoupper(trim((string) $request->input('currency', ''))) ?: '';
        if ($currency === '') {
            $currency = $package['currency'] ?? $this->baseCurrency();
        }

        return [
            'client_id'      => $request->int('client_id'),
            'package_id'     => $packageId,
            'title'          => mb_substr($title, 0, 200),
            'destination'    => $destination !== '' ? mb_substr($destination, 0, 180) : null,
            'start_date'     => $start,
            'end_date'       => $end,
            'pax_adults'     => max(1, $request->int('pax_adults')),
            'pax_children'   => max(0, $request->int('pax_children')),
            'status'         => (string) $request->input('status', 'enquiry'),
            'currency'       => mb_substr($currency, 0, 5),
            'total_amount'   => $total,
            'deposit_amount' => max(0, $deposit),
            'notes'          => trim((string) $request->input('notes')) ?: null,
        ];
    }

    /** A YYYY-MM-DD string if it is a real date, otherwise null. */
    private function cleanDate(string $value): ?string
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }

        $d = \DateTime::createFromFormat('Y-m-d', $value);

        return ($d && $d->format('Y-m-d') === $value) ? $value : null;
    }

    private function findOrFail(int $id): array
    {
        $booking = Database::first('SELECT * FROM bookings WHERE id = :id', ['id' => $id]);

        if (!$booking) {
            throw new HttpException(404, 'That booking does not exist.');
        }

        return $booking;
    }

    private function activeClients(): array
    {
        return Database::all("SELECT id, name FROM clients WHERE status = 'active' ORDER BY name");
    }

    private function activePackages(): array
    {
        return Database::all(
            'SELECT id, name, destination, price, currency, pricing_type, days, nights
               FROM tour_packages WHERE is_active = 1 ORDER BY sort_order, name'
        );
    }

    private function baseCurrency(): string
    {
        return strtoupper((string) Settings::get('currency', 'KES')) ?: 'KES';
    }
}
