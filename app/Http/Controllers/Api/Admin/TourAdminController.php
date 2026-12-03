<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Tour;
use Illuminate\Http\JsonResponse;
use App\Support\HtmlSanitizer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TourAdminController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Tour::query()->withCount('departures')->orderBy('sort_order');

        if ($search = $request->query('search')) {
            $query->where('title', 'like', "%{$search}%");
        }

        return response()->json($query->paginate(20)->withQueryString());
    }

    public function show(Tour $tour): JsonResponse
    {
        $tour->load(['categories:id', 'destinations:id', 'itineraryDays', 'prices', 'departures']);

        return response()->json($tour);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validated($request);
        // all or nothing: a failure half-way never leaves a tour without days
        $tour = DB::transaction(function () use ($data) {
            $tour = Tour::create($data['attributes']);
            $this->syncRelations($tour, $data);

            return $tour;
        });

        return response()->json($this->fresh($tour), 201);
    }

    public function update(Request $request, Tour $tour): JsonResponse
    {
        $data = $this->validated($request, $tour->id);
        // all or nothing: a failure half-way never leaves a tour without days
        DB::transaction(function () use ($tour, $data) {
            $tour->update($data['attributes']);
            $this->syncRelations($tour, $data);
        });

        return response()->json($this->fresh($tour));
    }

    public function destroy(Tour $tour): JsonResponse
    {
        $tour->delete();

        return response()->json(['message' => 'Tour deleted.']);
    }

    private function fresh(Tour $tour): Tour
    {
        return $tour->fresh(['categories:id', 'destinations:id', 'itineraryDays', 'prices', 'departures']);
    }

    /** @return array{attributes: array, categories: array, destinations: array, itinerary_days: array, prices: array, departures: array} */
    private function validated(Request $request, ?int $ignoreId = null): array
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'slug' => ['required', 'string', 'max:190', 'unique:tours,slug'.($ignoreId ? ",{$ignoreId}" : '')],
            'excerpt' => ['required', 'string'],
            'overview' => ['nullable', 'string'],
            'type' => ['required', 'in:join,private'],
            'duration_days' => ['required', 'integer', 'min:1'],
            'price_from' => ['required', 'numeric', 'min:0'],
            'rating' => ['required', 'numeric', 'min:0', 'max:5'],
            'reviews_count' => ['required', 'integer', 'min:0'],
            'image' => ['nullable', 'string', 'max:190'],
            'highlights' => ['nullable', 'array'],
            'highlights.*' => ['string'],
            'included' => ['nullable', 'array'],
            'included.*' => ['string'],
            'excluded' => ['nullable', 'array'],
            'excluded.*' => ['string'],
            'good_to_know' => ['nullable', 'array'],
            'good_to_know.*.title' => ['required', 'string'],
            'good_to_know.*.body' => ['required', 'string'],
            'is_featured' => ['boolean'],
            'is_best_seller' => ['boolean'],
            'is_published' => ['boolean'],
            'sort_order' => ['integer'],
            'categories' => ['array'],
            'categories.*' => ['integer', 'exists:tour_categories,id'],
            'destinations' => ['array'],
            'destinations.*' => ['integer', 'exists:destinations,id'],
            'itinerary_days' => ['array'],
            'itinerary_days.*.day_number' => ['required', 'integer', 'min:1'],
            'itinerary_days.*.title' => ['required', 'string', 'max:255'],
            'itinerary_days.*.description' => ['nullable', 'string'],
            'itinerary_days.*.meals' => ['nullable', 'string', 'max:255'],
            'itinerary_days.*.accommodation' => ['nullable', 'string', 'max:255'],
            'itinerary_days.*.distance' => ['nullable', 'string', 'max:255'],
            'itinerary_days.*.map_label' => ['nullable', 'string', 'max:120'],
            'itinerary_days.*.lat' => ['nullable', 'numeric', 'between:-90,90'],
            'itinerary_days.*.lng' => ['nullable', 'numeric', 'between:-180,180'],
            'prices' => ['array'],
            'prices.*.min_people' => ['required', 'integer', 'min:1'],
            'prices.*.max_people' => ['required', 'integer', 'min:1'],
            'prices.*.price' => ['required', 'numeric', 'min:0'],
            'departures' => ['array'],
            'departures.*.id' => ['nullable', 'integer'],
            'departures.*.start_date' => ['required', 'date'],
            'departures.*.end_date' => ['required', 'date', 'after_or_equal:departures.*.start_date'],
            'departures.*.price' => ['nullable', 'numeric'],
            'departures.*.seats_total' => ['required', 'integer', 'min:1'],
            'departures.*.seats_left' => ['required', 'integer', 'min:0'],
            'departures.*.status' => ['required', 'in:open,guaranteed,full'],
        ], [
            // say which row is wrong instead of "itinerary_days.3.title"
            'itinerary_days.*.title.required' => 'Day :position needs a title.',
            'itinerary_days.*.title.max' => 'Day :position: the title is too long (max 255 characters).',
            'itinerary_days.*.meals.max' => 'Day :position: meals is too long (max 255 characters).',
            'itinerary_days.*.accommodation.max' => 'Day :position: accommodation is too long (max 255 characters).',
            'itinerary_days.*.distance.max' => 'Day :position: distance is too long (max 255 characters).',
            'itinerary_days.*.map_label.max' => 'Day :position: the map name is too long (max 120 characters).',
            'itinerary_days.*.lat.*' => 'Day :position: the map location is invalid — choose it on the map again.',
            'itinerary_days.*.lng.*' => 'Day :position: the map location is invalid — choose it on the map again.',
            'good_to_know.*.title.required' => 'Good to know #:position needs a title.',
            'good_to_know.*.body.required' => 'Good to know #:position needs some text.',
            'prices.*.*' => 'Price tier #:position is incomplete.',
            'departures.*.start_date.*' => 'Departure #:position needs a start date.',
            'departures.*.end_date.required' => 'Departure #:position needs an end date.',
            'departures.*.end_date.date' => 'Departure #:position needs an end date.',
            'departures.*.end_date.after_or_equal' => 'Departure #:position ends before it starts.',
            'departures.*.seats_total.*' => 'Departure #:position: seats must be 1 or more.',
            'departures.*.seats_left.*' => 'Departure #:position: seats left must be 0 or more.',
        ]);

        return [
            'attributes' => collect($validated)->except([
                'categories', 'destinations', 'itinerary_days', 'prices', 'departures',
            ])->when(
                array_key_exists('overview', $validated),
                fn ($c) => $c->put('overview', HtmlSanitizer::clean($validated['overview'])),
            )->all(),
            'categories' => $validated['categories'] ?? null,
            'destinations' => $validated['destinations'] ?? null,
            'itinerary_days' => $validated['itinerary_days'] ?? null,
            'prices' => $validated['prices'] ?? null,
            'departures' => $validated['departures'] ?? null,
        ];
    }

    /** Replace nested collections wholesale when the payload carries them. */
    private function syncRelations(Tour $tour, array $data): void
    {
        if (is_array($data['categories'])) {
            $tour->categories()->sync($data['categories']);
        }
        if (is_array($data['destinations'])) {
            $tour->destinations()->sync($data['destinations']);
        }
        if (is_array($data['itinerary_days'])) {
            $tour->itineraryDays()->delete();
            $tour->itineraryDays()->createMany(array_map(function (array $day) {
                $day['description'] = HtmlSanitizer::clean($day['description'] ?? '') ?? '';

                return $day;
            }, $data['itinerary_days']));
        }
        if (is_array($data['prices'])) {
            $tour->prices()->delete();
            $tour->prices()->createMany($data['prices']);
        }
        if (is_array($data['departures'])) {
            // update rows in place (bookings point at departure ids), add new
            // ones, and remove only the departures that were deleted
            $keep = [];
            foreach ($data['departures'] as $row) {
                $id = $row['id'] ?? null;
                unset($row['id']);
                $existing = $id ? $tour->departures()->whereKey($id)->first() : null;
                if ($existing) {
                    $existing->update($row);
                    $keep[] = $existing->id;
                } else {
                    $keep[] = $tour->departures()->create($row)->id;
                }
            }
            $tour->departures()->whereNotIn('id', $keep)->delete();
        }
    }
}
