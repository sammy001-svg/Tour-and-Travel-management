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

/**
 * The tour catalogue: the trips we sell.
 *
 * A package is a template — a named trip to a destination, so many days
 * and nights, priced per person or per group, with what the price does
 * and does not include. Raising a booking from one is a separate module;
 * this is only the catalogue you pick from, shaped like the services one
 * it sits beside.
 */
class TourPackageController extends Controller
{
    public const PRICING_TYPES = [
        'per_person' => 'Per person',
        'per_group'  => 'Per group (total)',
        'from'       => 'From (per person)',
    ];

    public function index(Request $request): void
    {
        $search   = (string) $request->query('q', '');
        $category = (string) $request->query('category', '');
        $status   = (string) $request->query('status', '');

        $where  = ['1=1'];
        $params = [];

        if ($search !== '') {
            $where[] = '(name LIKE :q OR code LIKE :q2 OR destination LIKE :q3)';
            $params['q'] = $params['q2'] = $params['q3'] = '%' . $search . '%';
        }

        if ($category !== '') {
            $where[] = 'category = :cat';
            $params['cat'] = $category;
        }

        if ($status === 'active')   { $where[] = 'is_active = 1'; }
        if ($status === 'inactive') { $where[] = 'is_active = 0'; }

        $clause = implode(' AND ', $where);

        $packages = Database::all(
            "SELECT * FROM tour_packages
              WHERE {$clause}
           ORDER BY is_active DESC, sort_order, name",
            $params
        );

        $stats = Database::first(
            'SELECT COUNT(*) AS total,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) AS active
               FROM tour_packages'
        );

        $this->view('tour-packages/index', [
            'title'        => 'Tour packages',
            'packages'     => $packages,
            'stats'        => $stats,
            'categories'   => $this->categories(),
            'pricingTypes' => self::PRICING_TYPES,
            'filters'      => compact('search', 'category', 'status'),
        ]);
    }

    public function create(Request $request): void
    {
        $this->authorize('packages.manage');

        $this->view('tour-packages/form', [
            'title'        => 'New tour package',
            'package'      => null,
            'categories'   => $this->categories(),
            'pricingTypes' => self::PRICING_TYPES,
        ]);
    }

    public function store(Request $request): void
    {
        $this->authorize('packages.manage');

        $data               = $this->validated($request, null);
        $data['code']       = Numbering::next('tour_package');
        $data['created_by'] = Auth::id();

        $id = Database::insert('tour_packages', $data);

        ActivityLog::record('tour_package_created', 'tour_package', $id, 'Added tour package ' . $data['name']);

        Session::success('"' . $data['name'] . '" has been added to your tour catalogue.');
        Response::to('/tour-packages/' . $id);
    }

    public function show(Request $request): void
    {
        $package = $this->findOrFail($request->paramInt('id'));

        $itinerary = Database::all(
            'SELECT * FROM tour_itinerary_items WHERE package_id = :id ORDER BY sort_order, day_number, id',
            ['id' => $package['id']]
        );

        $this->view('tour-packages/show', [
            'title'        => $package['name'],
            'package'      => $package,
            'itinerary'    => $itinerary,
            'pricingTypes' => self::PRICING_TYPES,
        ]);
    }

    /** Add one day to a package's itinerary. */
    public function addItineraryItem(Request $request): void
    {
        $this->authorize('packages.manage');

        $package = $this->findOrFail($request->paramInt('id'));

        $title = trim((string) $request->input('title'));
        if ($title === '') {
            Session::error('A day needs a title.');
            Response::to('/tour-packages/' . $package['id']);
        }

        $count = (int) Database::scalar(
            'SELECT COUNT(*) FROM tour_itinerary_items WHERE package_id = :id',
            ['id' => $package['id']],
            0
        );

        // Day number defaults to the next one, but can be set by hand for a
        // "day 0" arrival night or two entries on one day.
        $day = $request->int('day_number');
        if ($day <= 0) {
            $day = $count + 1;
        }

        Database::insert('tour_itinerary_items', [
            'package_id'  => (int) $package['id'],
            'day_number'  => $day,
            'title'       => mb_substr($title, 0, 200),
            'description' => trim((string) $request->input('description')) ?: null,
            'overnight'   => trim((string) $request->input('overnight')) ?: null,
            'meals'       => trim((string) $request->input('meals')) ?: null,
            'sort_order'  => $count,
        ]);

        ActivityLog::record('tour_itinerary_added', 'tour_package', (int) $package['id'],
            'Added itinerary day to ' . $package['name']);

        Session::success('Day added to the itinerary.');
        Response::to('/tour-packages/' . $package['id']);
    }

    /** Remove one day from a package's itinerary. */
    public function removeItineraryItem(Request $request): void
    {
        $this->authorize('packages.manage');

        $package = $this->findOrFail($request->paramInt('id'));

        // Scoped to this package, so an id from another one is simply not
        // found rather than removed.
        Database::run(
            'DELETE FROM tour_itinerary_items WHERE id = :iid AND package_id = :pid',
            ['iid' => $request->paramInt('itemId'), 'pid' => $package['id']]
        );

        Session::success('Itinerary day removed.');
        Response::to('/tour-packages/' . $package['id']);
    }

    public function edit(Request $request): void
    {
        $this->authorize('packages.manage');

        $package = $this->findOrFail($request->paramInt('id'));

        $this->view('tour-packages/form', [
            'title'        => 'Edit ' . $package['name'],
            'package'      => $package,
            'categories'   => $this->categories(),
            'pricingTypes' => self::PRICING_TYPES,
        ]);
    }

    public function update(Request $request): void
    {
        $this->authorize('packages.manage');

        $package = $this->findOrFail($request->paramInt('id'));
        $data    = $this->validated($request, (int) $package['id']);

        Database::update('tour_packages', $data, ['id' => $package['id']]);

        ActivityLog::record('tour_package_updated', 'tour_package', (int) $package['id'], 'Updated tour package ' . $data['name']);

        Session::success('Tour package updated.');
        Response::to('/tour-packages/' . $package['id']);
    }

    public function destroy(Request $request): void
    {
        $this->authorize('packages.manage');

        $package = $this->findOrFail($request->paramInt('id'));

        // A package that has been booked is kept, not erased, so the
        // booking still shows what was sold. Deactivating takes it out of
        // the list you can book from without rewriting history.
        $booked = $this->isBooked((int) $package['id']);

        if ($booked) {
            Database::update('tour_packages', ['is_active' => 0], ['id' => $package['id']]);
            ActivityLog::record('tour_package_deactivated', 'tour_package', (int) $package['id'], 'Deactivated ' . $package['name']);
            Session::warning('"' . $package['name'] . '" has been booked before, so it was deactivated instead of deleted.');
            Response::to('/tour-packages');
        }

        Database::delete('tour_packages', ['id' => $package['id']]);
        ActivityLog::record('tour_package_deleted', 'tour_package', (int) $package['id'], 'Deleted ' . $package['name']);
        Session::success('"' . $package['name'] . '" has been deleted.');
        Response::to('/tour-packages');
    }

    // -- Internals -----------------------------------------------------

    /**
     * Whether any booking references this package.
     *
     * The bookings table arrives in a later migration, so this is guarded:
     * until it exists there is nothing that could have been booked, and
     * the package is freely deletable.
     */
    private function isBooked(int $packageId): bool
    {
        try {
            return (int) Database::scalar(
                'SELECT COUNT(*) FROM bookings WHERE package_id = :id',
                ['id' => $packageId],
                0
            ) > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    private function validated(Request $request, ?int $ignoreId): array
    {
        $v = new Validator($request->all());
        $v->require('name', 'Package name')
          ->maxLen('name', 180, 'Package name')
          ->maxLen('destination', 180, 'Destination')
          ->maxLen('category', 60, 'Category')
          ->maxLen('summary', 255, 'Summary')
          ->in('pricing_type', array_keys(self::PRICING_TYPES), 'Pricing type')
          ->numeric('price', 'Price')
          ->min('price', 0, 'Price');

        if ($v->fails()) {
            $v->redirectBack($ignoreId ? "/tour-packages/{$ignoreId}/edit" : '/tour-packages/create');
        }

        $days   = max(1, $request->int('days'));
        $nights = max(0, $request->int('nights'));
        $minPax = max(1, $request->int('min_pax'));
        $maxRaw = $request->int('max_pax');
        $maxPax = $maxRaw > 0 ? max($minPax, $maxRaw) : null;

        $currency = strtoupper(trim((string) $request->input('currency', ''))) ?: self::baseCurrency();

        return [
            'name'         => (string) $request->input('name'),
            'destination'  => trim((string) $request->input('destination')) ?: null,
            'category'     => trim((string) $request->input('category')) ?: null,
            'summary'      => trim((string) $request->input('summary')) ?: null,
            'description'  => trim((string) $request->input('description')) ?: null,
            'days'         => $days,
            'nights'       => $nights,
            'pricing_type' => (string) $request->input('pricing_type', 'per_person'),
            'price'        => $request->decimal('price'),
            'currency'     => mb_substr($currency, 0, 5),
            'min_pax'      => $minPax,
            'max_pax'      => $maxPax,
            'inclusions'   => trim((string) $request->input('inclusions')) ?: null,
            'exclusions'   => trim((string) $request->input('exclusions')) ?: null,
            'is_active'    => $request->bool('is_active') ? 1 : 0,
            'sort_order'   => max(0, $request->int('sort_order')),
        ];
    }

    private function findOrFail(int $id): array
    {
        $package = Database::first('SELECT * FROM tour_packages WHERE id = :id', ['id' => $id]);

        if (!$package) {
            throw new HttpException(404, 'That tour package does not exist.');
        }

        return $package;
    }

    /** The distinct category labels in use, for the filter dropdown. */
    private function categories(): array
    {
        return array_column(
            Database::all(
                "SELECT DISTINCT category FROM tour_packages
                  WHERE category IS NOT NULL AND category <> ''
               ORDER BY category"
            ),
            'category'
        );
    }

    private function baseCurrency(): string
    {
        return strtoupper((string) Settings::get('currency', 'KES')) ?: 'KES';
    }
}
