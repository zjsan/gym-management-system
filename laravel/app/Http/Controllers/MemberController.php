<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use App\Models\Member; 
use App\Models\GymSetting;
use App\Models\Payment;  
use App\Http\Requests\StoreMemberRequest;
use App\Http\Resources\MemberResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Database\Eloquent\Builder;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Mail\MemberQrCodeMail;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Auth;
use Throwable;
use Illuminate\Support\Carbon;
use App\Mail\PaymentReceiptMail;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;


class MemberController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'search'   => ['nullable', 'string', 'max:100'],
            'status'   => ['nullable', 'string', 'in:active,expiring_soon,expired'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'     => ['nullable', 'integer', 'min:1'],
        ]);

        $perPage = $validated['per_page'] ?? 10;
        $search  = isset($validated['search']) ? trim($validated['search']) : null;
        $status  = $validated['status'] ?? null;

        try {
            $query = Member::query();

            if (! empty($search)) {
                $escapedSearch = str_replace(
                    ['\\', '%', '_'],
                    ['\\\\', '\\%', '\\_'],
                    $search
                );

                $query->where(function (Builder $subQuery) use ($escapedSearch) {
                    $subQuery->where('membership_no', 'LIKE', "%{$escapedSearch}%")
                        ->orWhere('first_name', 'LIKE', "%{$escapedSearch}%")
                        ->orWhere('last_name', 'LIKE', "%{$escapedSearch}%")
                        ->orWhereRaw("CONCAT(first_name, ' ', last_name) LIKE ?", ["%{$escapedSearch}%"])
                        ->orWhere('email', 'LIKE', "%{$escapedSearch}%");
                });
            }

            if (! empty($status)) {
                $today = Carbon::today();

                if ($status === 'expiring_soon') {
                    // Active members whose membership ends within the next 7 days
                    $query->where('is_active', true)
                        ->whereNotNull('membership_end')
                        ->whereBetween('membership_end', [$today, Carbon::today()->addDays(7)->endOfDay()]);
                } elseif ($status === 'expired') {
                    // Explicitly inactive members OR members whose end date has passed
                    $query->where(function (Builder $subQuery) use ($today) {
                        $subQuery->where('is_active', false)
                            ->orWhere(function (Builder $nested) use ($today) {
                                $nested->whereNotNull('membership_end')
                                    ->where('membership_end', '<', $today);
                            });
                    });
                } elseif ($status === 'active') {
                    // Active members with an ongoing membership period
                    $query->where('is_active', true)
                        ->where(function (Builder $subQuery) use ($today) {
                            $subQuery->whereNull('membership_end')
                                ->orWhere('membership_end', '>=', $today);
                        });
                }
            }

            $query->orderBy('members.created_at', 'asc');

            $members = $query->paginate($perPage);

            return MemberResource::collection($members)->response();
        } catch (Throwable $e) {
            Log::error('Failed fetching members', [
                'exception' => $e,
            ]);

            return response()->json([
                'error' => 'Unable to retrieve members.',
            ], 500);
        }
    }

    /**
     * Attempt to send a mailable outside a DB transaction without failing the main operation.
     *
     * @return array{sent: bool, warning: ?string}
     */
    private function dispatchEmailSafely(?string $recipientEmail, object $mailable, string $failureMessage, array $logContext = []): array
    {
        if (! $recipientEmail) {
            return [
                'sent'    => false,
                'warning' => null,
            ];
        }

        try {
            Mail::to($recipientEmail)->send($mailable);

            return [
                'sent'    => true,
                'warning' => null,
            ];
        } catch (Throwable $mailEx) {
            Log::warning($failureMessage . ': ' . $mailEx->getMessage(), array_merge([
                'exception' => $mailEx,
            ], $logContext));

            return [
                'sent'    => false,
                'warning' => $failureMessage,
            ];
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreMemberRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $uploadedPath = null;

        try {
            if ($request->hasFile('photo')) {
                $uploadedPath = $request->file('photo')->store('members', 'public');
                $validated['photo_path'] = $uploadedPath;
            }

            $result = DB::transaction(function () use ($validated): array {
                $validated['membership_start'] = now();
                $validated['membership_end'] = now()->addDays(30);
                $validated['is_active'] = true;

                $member = Member::create($validated);

                $membershipFee = GymSetting::where('key', 'monthly_membership_fee')->value('value') ?? 1200.00;

                $payment = Payment::create([
                    'receipt_no'     => Payment::generateReceiptNumber(),
                    'member_id'      => $member->id,
                    'walkin_id'      => null,
                    'processed_by'   => Auth::id(),
                    'category'       => 'membership_registration',
                    'amount'         => $membershipFee,
                    'payment_method' => 'cash',
                    'paid_at'        => now(),
                    'notes'          => 'New member registration fee',
                ]);

                return [
                    'member'  => $member,
                    'payment' => $payment,
                ];
            });

            $member = $result['member'];
            $payment = $result['payment'];

            $receiptStatus = $this->dispatchEmailSafely(
                $member->email,
                new PaymentReceiptMail($payment, $member),
                'Member registered, but sending the payment receipt email failed.',
                ['member_id' => $member->id, 'payment_id' => $payment->id]
            );

            $qrStatus = $this->dispatchEmailSafely(
                $member->email,
                new MemberQrCodeMail($member),
                'Member registered, but sending the QR code pass email failed.',
                ['member_id' => $member->id]
            );

            $warnings = array_values(array_filter([
                $receiptStatus['warning'],
                $qrStatus['warning'],
            ]));

            return response()->json([
                'message'              => 'Member registered successfully.',
                'receipt_email_sent'   => $receiptStatus['sent'],
                'qr_email_sent'        => $qrStatus['sent'],
                'email_warnings'       => $warnings,
                'data'                 => new MemberResource($member),
                'payment'              => $payment,
            ], 201);

        } catch (Throwable $e) {
            if ($uploadedPath) {
                Storage::disk('public')->delete($uploadedPath);
            }

            Log::error('Member registration failed: ' . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'error' => 'Unable to register member at this time.',
            ], 500);
        }
    }

     /**
     * 
     * QR Code Image Rendering Endpoint
     */

    public function getQrCode(Member $member): JsonResponse
    {
        try {
            $token = DB::transaction(function () use ($member): string {
                $lockedMember = Member::query()
                    ->whereKey($member->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $lockedMember->qr_token) {
                    $lockedMember->update([
                        'qr_token' => Member::generateUniqueQrToken(),
                    ]);
                }

                return $lockedMember->qr_token ?? $lockedMember->member_code;
            });

            // Generate clean SVG payload encoding the qr_token
            $qrSvg = QrCode::size(250)
                ->margin(1)
                ->errorCorrection('H')// High error-correction for fast camera scanning
                ->generate($token);

            return response()->json([
                'success' => true,
                'data'    => [
                    'qr_code'  => (string) $qrSvg,
                    'qr_token' => $token,
                ],
            ], 200);
        } catch (Throwable $e) {
            Log::error("Failed generating QR code for member ID {$member->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'error'   => 'Unable to generate QR code.',
            ], 500);
        }
    }

    public function sendQrCodeEmail(Member $member): JsonResponse
    {
        if (! $member->email) {
            return response()->json([
                'success' => false,
                'message' => 'Member does not have an active email address registered.',
            ], 422);
        }

        $result = $this->dispatchEmailSafely(
            $member->email,
            new MemberQrCodeMail($member),
            'Failed to send QR code email.',
            ['member_id' => $member->id]
        );

        if (! $result['sent']) {
            return response()->json([
                'success' => false,
                'message' => $result['warning'] ?? 'Failed to send QR code email.',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'QR Code email sent successfully.',
        ], 200);
    }

   public function regenerateQrToken(Member $member): JsonResponse
    {
        try {
            $updatedMember = DB::transaction(function () use ($member): Member {
                $lockedMember = Member::query()
                    ->whereKey($member->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $lockedMember->update([
                    'qr_token' => Member::generateUniqueQrToken(),
                ]);

                return $lockedMember->fresh();
            });

            return (new MemberResource($updatedMember))
                ->additional(['message' => 'QR Code successfully regenerated.'])
                ->response()
                ->setStatusCode(200);
        } catch (Throwable $e) {
            Log::error("QR token regeneration failed for member ID {$member->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'error' => 'Failed to regenerate QR code.',
            ], 500);
        }
    }

    /**
     * Flexible Day Adjustment Endpoint
     * Allows staff to increase or decrease days manually if business was shut down unexpectedly.
     */

    public function renewMembership(Member $member): JsonResponse
    {
        try {
            $result = DB::transaction(function () use ($member): array {
                $lockedMember = Member::query()
                    ->whereKey($member->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $lockedMember->can_renew) {
                    throw ValidationException::withMessages([
                        'membership' => [
                            'Lockout active. Members cannot renew their membership until 30 days have passed.',
                        ],
                    ]);
                }

                $lockedMember->renew();

                $renewalFee = GymSetting::where('key', 'monthly_membership_fee')->value('value') ?? 1200.00;

                $payment = Payment::create([
                    'receipt_no'     => Payment::generateReceiptNumber(),
                    'member_id'      => $lockedMember->id,
                    'walkin_id'      => null,
                    'processed_by'   => Auth::id(),
                    'category'       => 'membership_renewal',
                    'amount'         => $renewalFee,
                    'payment_method' => 'cash',
                    'paid_at'        => now(),
                    'notes'          => 'Monthly membership renewal fee',
                ]);

                return [
                    'member'  => $lockedMember->fresh(),
                    'payment' => $payment,
                ];
            });

            $renewedMember = $result['member'];
            $payment = $result['payment'];

            $receiptStatus = $this->dispatchEmailSafely(
                $renewedMember->email,
                new PaymentReceiptMail($payment, $renewedMember),
                'Membership renewed, but sending the receipt email failed.',
                ['member_id' => $renewedMember->id, 'payment_id' => $payment->id]
            );

            return response()->json([
                'message'         => 'Membership renewed successfully.',
                'receipt_sent'    => $receiptStatus['sent'],
                'receipt_warning' => $receiptStatus['warning'],
                'data'            => new MemberResource($renewedMember),
                'payment'         => $payment,
            ], 200);
            
        } catch (ValidationException $e) {
            return response()->json([
                'error'  => collect($e->errors())->flatten()->first()
                    ?? 'Lockout active. Members cannot renew their membership until 30 days have passed.',
                'errors' => $e->errors(),
            ], 422);
        } catch (Throwable $e) {
            Log::error("Renewal failed for member ID {$member->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'error' => 'An error occurred during renewal.',
            ], 500);
        }
    }

    /**
     * Flexible Day Adjustment Endpoint
     * Allows admins to increase or decrease membership days manually
     * (for example, during unexpected business closures).
     */
    public function adjustDays(Request $request, Member $member): JsonResponse
    {
        try {
            Gate::authorize('admin-only');

            $validated = $request->validate([
                'days' => ['required', 'integer', 'not_in:0', 'min:-365', 'max:365'],
            ]);

            $days = (int) $validated['days'];

            DB::transaction(function () use ($member, $days): void {
                $lockedMember = Member::query()
                    ->whereKey($member->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! $lockedMember->is_active) {
                    throw ValidationException::withMessages([
                        'membership' => [
                            'Adjustment is locked. Days cannot be adjusted until the membership is renewed.',
                        ],
                    ]);
                }

                $lockedMember->adjustMembership($days);
            });

            $member->refresh();

            return response()->json([
                'message' => "Membership period adjusted by {$days} day(s).",
                'member'  => new MemberResource($member),
            ], 200);
        } catch (AuthorizationException $e) {
            return response()->json([
                'error' => 'Unauthorized. Admin access is required to adjust membership days.',
            ], 403);
        } catch (ValidationException $e) {
            return response()->json([
                'error'  => collect($e->errors())->flatten()->first()
                    ?? 'Adjustment is locked. Days cannot be adjusted until the membership is renewed.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Throwable $e) {
            Log::error("Day adjustment failed for member ID {$member->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'error' => 'Failed to adjust membership parameters.',
            ], 500);
        }
    }
    
    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    /**
     * Update the specified resource in storage.
     */
    public function update(StoreMemberRequest $request, Member $member): JsonResponse
    {
        $validated = $request->validated();
        $oldPhotoPath = $member->photo_path;
        $newUploadedPath = null;

        try {
            $updatedMember = DB::transaction(function () use ($request, $member, $validated, $oldPhotoPath, &$newUploadedPath): Member {
                if ($request->hasFile('photo')) {
                    $newUploadedPath = $request->file('photo')->store('members', 'public');
                    $validated['photo_path'] = $newUploadedPath;
                }

                $member->update($validated);

                //delete the old photo if there's a new one
                if ($request->hasFile('photo') && $oldPhotoPath && $oldPhotoPath !== $newUploadedPath) {
                    DB::afterCommit(function () use ($oldPhotoPath): void {
                        Storage::disk('public')->delete($oldPhotoPath);
                    });
                }

                return $member->fresh();
            });

            return response()->json([
                'message' => 'Member updated successfully',
                'member'  => new MemberResource($updatedMember),
            ], 200);
        } 
        catch (ValidationException $e) {
            if ($newUploadedPath) {
                Storage::disk('public')->delete($newUploadedPath);
            }

            return response()->json([
                'message' => collect($e->errors())->flatten()->first() ?? 'Validation failed.',
                'error'   => collect($e->errors())->flatten()->first() ?? 'Validation failed.',
                'errors'  => $e->errors(),
            ], 422);
        } 
        catch (Throwable $e) {
            if ($newUploadedPath) {
                Storage::disk('public')->delete($newUploadedPath);
            }

            Log::error("Failed updating member ID {$member->id}: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            return response()->json([
                'error' => 'Update transaction failed.',
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Member $member)
    {
 
    }
}
