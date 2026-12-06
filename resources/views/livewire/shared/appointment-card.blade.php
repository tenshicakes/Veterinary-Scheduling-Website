<div x-data="{ receiptModalUrl: null }" @keydown.escape.window="receiptModalUrl = null">
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($appointments as $appt)
            @php
                $receiptPath = null;
                $displayNotes = $appt->notes;

                if ($appt->notes && str_starts_with($appt->notes, 'Payment Receipt: ')) {
                    $parts = explode(' | Extra Notes: ', $appt->notes, 2);
                    $receiptPath = trim(str_replace('Payment Receipt: ', '', $parts[0]));
                    $displayNotes = $parts[1] ?? null;
                }
            @endphp

            <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-5 flex flex-col justify-between transition hover:shadow-md">
                
                <div>
                    <!-- Timestamp -->
                    <div class="text-[10px] uppercase tracking-wide text-gray-500 font-bold mb-2">
                        Requested on {{ \Carbon\Carbon::parse($appt->created_at)->format('M d, Y - h:i A') }}
                    </div>

                    <!-- Names and Status -->
                    <div class="flex justify-between items-start mb-4 border-b border-gray-100 pb-3">
                        <div>
                            <h4 class="font-bold text-gray-800 text-lg">{{ $appt->patient_name ?? 'Unknown Owner' }}</h4>
                            <p class="text-sm text-gray-500">Pet: <span class="font-bold text-gray-700">{{ $appt->pet_name ?? 'Unknown' }}</span></p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-bold text-white 
                            {{ $appt->status == 'Pending' ? 'bg-yellow-500' : '' }}
                            {{ $appt->status == 'Approved' ? 'bg-green-500' : '' }}
                            {{ in_array($appt->status, ['Cancelled', 'Rejected', 'No-Show']) ? 'bg-red' : '' }}
                            {{ $appt->status == 'Completed' ? 'bg-gray-500' : '' }}">
                            {{ $appt->status }}
                        </span>
                    </div>

                    <!-- Appointment Details -->
                    <div class="flex flex-col gap-2 mb-4 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-500">Appt Date:</span>
                            <span class="font-bold text-gray-800 text-right">
                                {{ \Carbon\Carbon::parse($appt->appointmentdate)->format('M d, Y') }}<br>
                                {{ \Carbon\Carbon::parse($appt->appointmenttime)->format('h:i A') }}
                            </span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Service:</span>
                            <span class="font-bold text-gray-800 text-right">{{ $appt->service_name ?? 'N/A' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-500">Total:</span>
                            <span class="font-bold text-green-600">₱{{ number_format($appt->service_price ?? 0, 2) }}</span>
                        </div>
                    </div>

                    <!-- Payment Receipt Button -->
                    @if($receiptPath)
                        <div class="mb-3">
                            <button type="button"
                                    @click="receiptModalUrl = '{{ asset('storage/' . $receiptPath) }}'"
                                    class="w-full flex items-center justify-between gap-3 bg-blue-50 hover:bg-blue-100 border border-blue-200 rounded-lg p-2.5 transition text-left cursor-pointer group">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <img src="{{ asset('storage/' . $receiptPath) }}" alt="Receipt Thumbnail" class="w-10 h-10 rounded object-cover border border-blue-200 bg-white shrink-0">
                                    <div class="truncate">
                                        <span class="block text-xs font-bold text-blue group-hover:underline">View Payment Receipt</span>
                                        <span class="block text-[11px] text-gray-500">Click to inspect screenshot</span>
                                    </div>
                                </div>
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="text-blue shrink-0">
                                    <path d="M15 3h6v6"/><path d="M10 14 21 3"/><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                </svg>
                            </button>
                        </div>
                    @endif

                    <!-- Extra / Legacy Notes -->
                    @if(!empty($displayNotes))
                        <div class="bg-gray-50 rounded border border-gray-200 p-3 mb-4 text-xs text-gray-700 wrap-break-word max-h-24 overflow-y-auto">
                            <strong>Notes:</strong><br>
                            {{ $displayNotes }}
                        </div>
                    @endif
                </div>

                @if(!isset($isUserView))
                    <div class="flex flex-wrap gap-2 mt-3 pt-3 border-t border-gray-100">
                        @if($appt->status == 'Pending')
                            <!-- Confirm to verify payment before approving -->
                            <button wire:confirm="Approve this appointment? Ensure you have verified the payment receipt." 
                                    wire:click="updateStatus({{ $appt->appointmentID }}, 'Approved')" 
                                    class="flex-1 min-w-20 bg-blue text-white font-bold py-1.5 px-2 rounded shadow-sm hover:bg-blue-900 transition text-xs">Approve</button>
                            
                            <button wire:click="openRescheduleModal({{ $appt->appointmentID }}, '{{ $appt->patient_name ?? 'Unknown Owner' }}')" 
                                    class="flex-1 min-w-20 bg-white text-black font-bold py-1.5 px-2 rounded shadow-sm hover:bg-gray-500 hover:text-white transition text-xs">Reschedule</button>
                            
                            <!-- Confirm to prevent accidental rejections -->
                            <button wire:confirm="Are you sure you want to REJECT this pending request?" 
                                    wire:click="updateStatus({{ $appt->appointmentID }}, 'Rejected')" 
                                    class="flex-1 min-w-20 bg-red-500 text-white font-bold py-1.5 px-2 rounded shadow-sm hover:bg-red-600 transition text-xs">Reject</button>
                        
                        @elseif($appt->status == 'Approved')
                            <!-- Confirm to mark as completed -->
                            <button wire:confirm="Mark this appointment as Completed?" 
                                    wire:click="updateStatus({{ $appt->appointmentID }}, 'Completed')" 
                                    class="flex-1 min-w-18.75 bg-blue text-white font-bold py-1.5 px-2 rounded shadow-sm hover:bg-blue-900 transition text-xs">Complete</button>
                            
                            <!-- Confirm to verify No-Shows -->
                            <button wire:confirm="Are you sure this patient is a No-Show? This will move them to History." 
                                    wire:click="updateStatus({{ $appt->appointmentID }}, 'No-Show')" 
                                    class="flex-1 min-w-18.75 bg-black text-white font-bold py-1.5 px-2 rounded shadow-sm hover:bg-white hover:text-black transition text-xs">No-Show</button>
                            
                            <button wire:click="openRescheduleModal({{ $appt->appointmentID }}, '{{ $appt->patient_name ?? 'Unknown Owner' }}')" 
                                    class="flex-1 min-w-18.75 bg-white text-black font-bold py-1.5 px-2 rounded shadow-sm hover:bg-gray-500 hover:text-white transition text-xs">Reschedule</button>
                            
                            <!-- Confirm to prevent accidental cancellations -->
                            <button wire:confirm="Are you sure you want to CANCEL this approved appointment?" 
                                    wire:click="updateStatus({{ $appt->appointmentID }}, 'Cancelled')" 
                                    class="flex-1 min-w-18.75 bg-red-500 text-white font-bold py-1.5 px-2 rounded shadow-sm hover:bg-red-600 transition text-xs">Cancel</button>
                        @endif
                    </div>
                @endif
                
            </div>
        @empty
            <div class="col-span-1 md:col-span-2 lg:col-span-3 bg-white p-8 rounded-xl border border-dashed border-gray-300 text-center text-gray-500">
                No appointments found for this tab or search query.
            </div>
        @endforelse
    </div>

    <!-- PAYMENT RECEIPT LIGHTBOX MODAL -->
    <div x-show="receiptModalUrl" 
         x-transition.opacity
         style="display: none;"
         @click.self="receiptModalUrl = null"
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-gray-900/75">
        <div class="relative bg-white rounded-xl shadow-2xl max-w-lg w-full p-4 md:p-6 flex flex-col items-center">
            <div class="w-full flex justify-between items-center pb-3 mb-4 border-b border-gray-200">
                <h3 class="text-lg font-extrabold text-blue">Payment Receipt</h3>
                <button type="button" @click="receiptModalUrl = null" class="text-gray-400 hover:text-red-500 transition cursor-pointer">
                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                </button>
            </div>

            <div class="w-full flex justify-center bg-gray-50 rounded-lg border border-gray-200 p-2 max-h-[70vh] overflow-auto">
                <img :src="receiptModalUrl" alt="Full Payment Receipt" class="max-h-[65vh] w-auto object-contain rounded">
            </div>

            <div class="w-full flex justify-between items-center mt-4 pt-3 border-t border-gray-100">
                <a :href="receiptModalUrl" target="_blank" class="text-xs font-bold text-blue hover:underline flex items-center gap-1">
                    Open original image in new tab
                </a>
                <button type="button" @click="receiptModalUrl = null" class="px-5 py-2 rounded-lg font-bold text-sm text-gray-700 bg-gray-100 hover:bg-gray-200 transition cursor-pointer">
                    Close
                </button>
            </div>
        </div>
    </div>
</div>