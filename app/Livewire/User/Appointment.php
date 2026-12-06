<?php

namespace App\Livewire\User;

use App\Models\Appointment as AppointmentModel;
use App\Models\Info;
use App\Models\Service;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('layouts.usermaster')]
class Appointment extends Component
{
    use WithFileUploads;
    
    public $currentStep = 1;

    public $selectedPet = null;

    public $selectedService = null;

    public $selectedDate = null;

    public $selectedTime = null;

    public $paymentScreenshot;

    public $referenceNumber = '';

    public $notes = '';

    // --- SCHEDULING LOGIC ---

    public function getUnavailableDates($availableDates)
    {
        $overrides = $this->getOverrides();
        $adminClosedDates = $overrides['closed_dates'] ?? [];
        $fullyBookedDates = [];

        $globalOpen = $overrides['operating_hours']['open'] ?? '09:00';
        $globalClose = $overrides['operating_hours']['close'] ?? '17:00';

        foreach ($availableDates as $date) {
            $openTime = Carbon::parse($globalOpen);
            $closeTime = Carbon::parse($globalClose);
            $totalBaseSlots = 0;

            while ($openTime->lessThan($closeTime)) {
                $totalBaseSlots++;
                $openTime->addHour();
            }

            $adminBlockedCount = count($overrides['blocked_timeslots'][$date] ?? []);
            $maxCapacityForThisDay = $totalBaseSlots - $adminBlockedCount;

            $dbCount = AppointmentModel::where('appointmentdate', $date)
                ->whereIn('status', ['Pending', 'Approved'])
                ->count();

            if ($maxCapacityForThisDay > 0 && $dbCount >= $maxCapacityForThisDay) {
                $fullyBookedDates[] = $date;
            }
        }

        return array_unique(array_merge($fullyBookedDates, $adminClosedDates));
    }

    public function getAvailableTimeSlots()
    {
        if (! $this->selectedDate) {
            return [];
        }

        $overrides = $this->getOverrides();

        $openTime = Carbon::parse($overrides['operating_hours']['open'] ?? '09:00');
        $closeTime = Carbon::parse($overrides['operating_hours']['close'] ?? '17:00');

        $allSlots = [];
        while ($openTime->lessThan($closeTime)) {
            $allSlots[] = $openTime->format('h:i A');
            $openTime->addHour();
        }

        $bookedRecords = AppointmentModel::where('appointmentdate', $this->selectedDate)
            ->whereIn('status', ['Pending', 'Approved'])
            ->pluck('appointmenttime')
            ->toArray();

        $bookedSlots = array_map(function ($time) {
            return Carbon::parse($time)->format('h:i A');
        }, $bookedRecords);

        $adminBlockedSlots = $overrides['blocked_timeslots'][$this->selectedDate] ?? [];

        $availableSlots = [];

        foreach ($allSlots as $slot) {
            if (in_array($slot, $bookedSlots) || in_array($slot, $adminBlockedSlots)) {
                continue;
            }
            $availableSlots[] = $slot;
        }

        return $availableSlots;
    }

    public function selectDate($date)
    {
        $this->selectedDate = $date;
        $this->selectedTime = null;
        $this->resetErrorBag('selection');
    }

    private function getOverrides()
    {
        if (Storage::exists('schedule_overrides.json')) {
            return json_decode(Storage::get('schedule_overrides.json'), true);
        }

        return ['closed_dates' => [], 'blocked_timeslots' => []];
    }

    public function removeScreenshot()
    {
        $this->reset('paymentScreenshot');
        $this->resetErrorBag('paymentScreenshot');
    }

    public function nextStep()
    {
        // Step 1: Did they pick pet?
        if ($this->currentStep == 1 && ! $this->selectedPet) {
            $this->addError('selection', 'Please select a pet to continue.');

            return;
        }

        // Step 2 : Did they pick a service?
        if ($this->currentStep == 2 && ! $this->selectedService) {
            $this->addError('selection', 'Please select a service to continue.');

            return;
        }

        // Step 3: Did they pick both date and time?
        if ($this->currentStep == 3 && (! $this->selectedDate || ! $this->selectedTime)) {
            $this->addError('selection', 'Please select both an available date and time.');

            return;
        }

        $this->resetErrorBag();
        $this->currentStep++;
    }

    public function previousStep()
    {
        $this->resetErrorBag();
        $this->currentStep--;
    }

    // --- FINAL SUBMISSION ---

    // --- FINAL SUBMISSION ---

    public function confirmAppointment()
    {
        $this->validate([
            'paymentScreenshot' => 'required|image|mimes:jpg,jpeg,png,webp|max:5120',
            'notes' => 'nullable|string|max:1000',
        ], [
            'paymentScreenshot.required' => 'Please upload a screenshot of your payment receipt to proceed.',
            'paymentScreenshot.image' => 'The uploaded file must be a valid image.',
            'paymentScreenshot.mimes' => 'Only JPG, JPEG, PNG, or WEBP screenshots are accepted.',
            'paymentScreenshot.max' => 'The screenshot file size must not exceed 5MB.',
        ]);

        if (! $this->selectedPet || ! $this->selectedService || ! $this->selectedDate || ! $this->selectedTime) {
            $this->addError('selection', 'Missing information. Please go back and check your selections.');

            return;
        }

        // Store inside storage/app/public/payment_receipts
        $receiptPath = $this->paymentScreenshot->store('payment_receipts', 'public');

        $combinedNotes = 'Payment Receipt: ' . $receiptPath;
        if (! empty($this->notes)) {
            $combinedNotes .= ' | Extra Notes: ' . $this->notes;
        }

        AppointmentModel::create([
            'userID' => Auth::id(),
            'infoID' => $this->selectedPet,
            'serviceID' => $this->selectedService,
            'appointmentdate' => $this->selectedDate,
            'appointmenttime' => Carbon::parse($this->selectedTime)->format('H:i:s'), // Format to 24hr for MySQL
            'status' => 'Pending',
            'notes' => $combinedNotes,
        ]);

        session()->flash('success', 'Your appointment request is pending payment verification!');

        return redirect()->route('user.home');
    }

    // --- PAGE DISPLAY ---

    public function render()
    {

        $pets = Info::where('userID', Auth::id())->get();
        $services = Service::where('isactive', true)->get();
        $now = Carbon::now();
        $startDate = $now->copy()->addDay()->startOfDay(); // Tomorrow
        $availableDates = [];
        for ($i = 0; $i < 3; $i++) {
            $availableDates[] = $startDate->copy()->addDays($i)->format('Y-m-d');
        }

        $startOfMonth = $startDate->copy()->startOfMonth();
        $daysInMonth = $startOfMonth->daysInMonth;
        $firstDayOfWeek = $startOfMonth->dayOfWeek; // 0 = Sun, 6 = Sat
        $currentMonthName = $startOfMonth->format('F Y');
        $currentYearMonth = $startOfMonth->format('Y-m');

        if (! $this->selectedDate || ! in_array($this->selectedDate, $availableDates)) {
            $this->selectedDate = $availableDates[0];
        }

        return view('livewire.user.appointment', [
            'pets' => $pets,
            'services' => $services,
            'daysInMonth' => $daysInMonth,
            'firstDayOfWeek' => $firstDayOfWeek,
            'currentMonthName' => $currentMonthName,
            'currentYearMonth' => $currentYearMonth,
            'today' => $startDate, // Use start date for calendar logic
            'availableDates' => $availableDates, // Pass the 3 available dates
            'unavailableDates' => $this->getUnavailableDates($availableDates),
            'timeSlots' => $this->getAvailableTimeSlots(),
        ]);
    }
}
