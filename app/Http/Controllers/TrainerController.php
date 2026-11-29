<?php

namespace App\Http\Controllers;

use App\Models\Trainer;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class TrainerController extends Controller
{
    /**
     * Display the main portal page.
     */
    public function index()
    {
        $trainers = Trainer::orderBy('full_name')->get();

        $initialState = [
            'trainers'               => $trainers->map->toFrontendArray()->values(),
            'stats'                  => $this->getSummaryStats(),
            'specialisations'        => $this->getAllSpecialisations(),
            'defaultSpecialisations' => Trainer::DEFAULT_SPECIALISATIONS,
            'bootError'              => null,
        ];

        return view('trainers.index', compact('initialState'));
    }

    /**
     * API: List trainers with optional search/filter/sort.
     */
    public function apiList(Request $request): JsonResponse
    {
        $query = Trainer::query();

        // Search by name
        if ($search = $request->input('search')) {
            $query->where('full_name', 'LIKE', '%' . $search . '%');
        }

        // Filter by specialisation
        if ($spec = $request->input('specialisation')) {
            if ($spec !== 'all') {
                $query->where('specialisation', $spec);
            }
        }

        // Filter by experience range
        if ($expRange = $request->input('experience_range')) {
            match ($expRange) {
                '0-2'  => $query->whereBetween('experience_years', [0, 2]),
                '3-5'  => $query->whereBetween('experience_years', [3, 5]),
                '6-10' => $query->whereBetween('experience_years', [6, 10]),
                '10+'  => $query->where('experience_years', '>', 10),
                default => null,
            };
        }

        // Filter by minimum experience
        if ($minExp = $request->input('min_experience')) {
            if (is_numeric($minExp)) {
                $query->where('experience_years', '>=', (float) $minExp);
            }
        }

        // Sort
        $sort = $request->input('sort', 'name_asc');
        match ($sort) {
            'name_desc'   => $query->orderBy('full_name', 'desc'),
            'exp_desc'    => $query->orderBy('experience_years', 'desc'),
            'exp_asc'     => $query->orderBy('experience_years', 'asc'),
            'amount_desc' => $query->orderBy('monthly_amount', 'desc'),
            'amount_asc'  => $query->orderBy('monthly_amount', 'asc'),
            'recent'      => $query->orderBy('created_at', 'desc'),
            default       => $query->orderBy('full_name', 'asc'),
        };

        $trainers = $query->get();

        return response()->json([
            'ok'              => true,
            'trainers'        => $trainers->map->toFrontendArray()->values(),
            'stats'           => $this->getSummaryStats(),
            'specialisations' => $this->getAllSpecialisations(),
        ]);
    }

    /**
     * API: Show a single trainer.
     */
    public function apiShow(int $id): JsonResponse
    {
        $trainer = Trainer::find($id);
        if (!$trainer) {
            return response()->json(['ok' => false, 'message' => 'Trainer record not found.'], 404);
        }

        return response()->json([
            'ok'      => true,
            'trainer' => $trainer->toFrontendArray(),
        ]);
    }

    /**
     * API: Store a new trainer.
     */
    public function apiStore(Request $request): JsonResponse
    {
        $validation = $this->validateTrainerRequest($request);
        if ($validation->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Please fix the highlighted validation errors.',
                'errors'  => $validation->errors()->messages(),
            ], 422);
        }

        $data = $this->prepareTrainerData($request);

        // Check unique email
        if (Trainer::where('email', $data['email'])->exists()) {
            return response()->json([
                'ok'      => false,
                'message' => 'A trainer with this email address already exists.',
                'errors'  => ['email' => ['This email address is already registered to another trainer.']],
            ], 422);
        }

        $trainer = Trainer::create($data);

        return response()->json([
            'ok'              => true,
            'message'         => 'Trainer record added successfully.',
            'trainer'         => $trainer->toFrontendArray(),
            'stats'           => $this->getSummaryStats(),
            'specialisations' => $this->getAllSpecialisations(),
        ], 201);
    }

    /**
     * API: Update an existing trainer.
     */
    public function apiUpdate(Request $request, int $id): JsonResponse
    {
        $trainer = Trainer::find($id);
        if (!$trainer) {
            return response()->json(['ok' => false, 'message' => 'Trainer record not found.'], 404);
        }

        $validation = $this->validateTrainerRequest($request);
        if ($validation->fails()) {
            return response()->json([
                'ok'      => false,
                'message' => 'Please fix the highlighted validation errors.',
                'errors'  => $validation->errors()->messages(),
            ], 422);
        }

        $data = $this->prepareTrainerData($request);

        // Check unique email (exclude current trainer)
        if (Trainer::where('email', $data['email'])->where('id', '!=', $id)->exists()) {
            return response()->json([
                'ok'      => false,
                'message' => 'A trainer with this email address already exists.',
                'errors'  => ['email' => ['This email address is already registered to another trainer.']],
            ], 422);
        }

        $trainer->update($data);

        return response()->json([
            'ok'              => true,
            'message'         => 'Trainer record updated successfully.',
            'trainer'         => $trainer->fresh()->toFrontendArray(),
            'stats'           => $this->getSummaryStats(),
            'specialisations' => $this->getAllSpecialisations(),
        ]);
    }

    /**
     * API: Delete a trainer.
     */
    public function apiDestroy(int $id): JsonResponse
    {
        $trainer = Trainer::find($id);
        if (!$trainer) {
            return response()->json(['ok' => false, 'message' => 'Trainer record not found.'], 404);
        }

        $trainer->delete();

        return response()->json([
            'ok'              => true,
            'message'         => 'Trainer record deleted successfully.',
            'stats'           => $this->getSummaryStats(),
            'specialisations' => $this->getAllSpecialisations(),
        ]);
    }

    /**
     * Validate trainer request data.
     */
    private function validateTrainerRequest(Request $request)
    {
        return Validator::make($request->all(), [
            'full_name'         => ['required', 'string', 'min:2', 'max:100', 'regex:/^[\p{L}\p{M}\s.\'-]+$/u'],
            'phone'             => ['required', 'string', 'min:7', 'max:25'],
            'email'             => ['required', 'email', 'max:150'],
            'specialisation'    => ['required', 'string', 'min:2', 'max:80'],
            'experience_years'  => ['required', 'numeric', 'min:0', 'max:60'],
            'shift_start'       => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'shift_end'         => ['required', 'regex:/^([01]\d|2[0-3]):[0-5]\d$/'],
            'working_days'      => ['required'],
            'compensation_type' => ['required', Rule::in(Trainer::VALID_COMPENSATION_TYPES)],
            'monthly_amount'    => ['required', 'numeric', 'min:1', 'max:10000000'],
            'status'            => ['sometimes', Rule::in(Trainer::VALID_STATUSES)],
            'certifications'    => ['nullable', 'string', 'max:255'],
            'notes'             => ['nullable', 'string', 'max:1000'],
        ], [
            'full_name.required'    => 'Trainer name is required.',
            'full_name.regex'       => 'Trainer name may only contain letters, spaces, periods, hyphens, and apostrophes.',
            'phone.required'        => 'Phone number is required.',
            'email.required'        => 'Email address is required.',
            'email.email'           => 'Enter a valid email address.',
            'specialisation.required' => 'Specialisation is required.',
            'experience_years.required' => 'Experience (in years) is required.',
            'shift_start.required'  => 'Shift start time is required.',
            'shift_end.required'    => 'Shift end time is required.',
            'working_days.required' => 'Select at least one working day.',
            'compensation_type.required' => 'Select either Monthly Salary or Monthly Fee.',
            'monthly_amount.required' => 'Monthly salary or fee amount is required.',
        ]);
    }

    /**
     * Prepare trainer data from request.
     */
    private function prepareTrainerData(Request $request): array
    {
        $workingDays = $request->input('working_days', []);
        if (is_string($workingDays)) {
            $workingDays = array_filter(array_map('trim', explode(',', $workingDays)), fn ($v) => $v !== '');
        }
        // Normalize days order
        $validDays = Trainer::VALID_DAYS;
        $workingDays = array_values(array_filter($workingDays, fn ($d) => in_array(ucfirst(strtolower($d)), $validDays)));
        $workingDays = array_map(fn ($d) => ucfirst(strtolower($d)), $workingDays);
        usort($workingDays, fn ($a, $b) => array_search($a, $validDays) <=> array_search($b, $validDays));

        return [
            'full_name'         => trim($request->input('full_name', '')),
            'phone'             => trim($request->input('phone', '')),
            'email'             => strtolower(trim($request->input('email', ''))),
            'specialisation'    => trim($request->input('specialisation', '')),
            'experience_years'  => round((float) $request->input('experience_years', 0), 1),
            'shift_start'       => $request->input('shift_start'),
            'shift_end'         => $request->input('shift_end'),
            'working_days'      => implode(',', $workingDays),
            'compensation_type' => strtolower($request->input('compensation_type', 'salary')),
            'monthly_amount'    => round((float) $request->input('monthly_amount', 0), 2),
            'status'            => strtolower($request->input('status', 'active')),
            'certifications'    => trim($request->input('certifications', '')),
            'notes'             => trim($request->input('notes', '')),
        ];
    }

    /**
     * Get summary statistics.
     */
    private function getSummaryStats(): array
    {
        $total = Trainer::count();
        $active = Trainer::where('status', 'active')->count();
        $specs = Trainer::distinct('specialisation')->count('specialisation');
        $avgExp = round((float) Trainer::avg('experience_years'), 1);
        $totalPayroll = Trainer::sum('monthly_amount');
        $salaried = Trainer::where('compensation_type', 'salary')->count();
        $feeBased = Trainer::where('compensation_type', 'fee')->count();

        return [
            'total_trainers'       => $total,
            'active_trainers'      => $active,
            'specialisations_count' => $specs,
            'avg_experience'       => $avgExp,
            'total_monthly_payroll' => round((float) $totalPayroll, 2),
            'salaried_count'       => $salaried,
            'fee_based_count'      => $feeBased,
        ];
    }

    /**
     * Get all unique specialisations.
     */
    private function getAllSpecialisations(): array
    {
        $dbSpecs = Trainer::distinct()->pluck('specialisation')->filter()->values()->toArray();
        $merged = array_unique(array_merge(Trainer::DEFAULT_SPECIALISATIONS, $dbSpecs));
        sort($merged);
        return array_values($merged);
    }
}
