<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Filament\Resources\Orders\OrderResource;
use App\Mail\PaymentSuccessfulMail;
use App\Models\ProductVarient;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['tracking_number'] ??= 'ORD-' . strtoupper(Str::random(12));
        $data['shipping_address_id'] ??= null;

        $isManualOrder = (bool) ($this->data['is_manual_order'] ?? true);

        if (! $isManualOrder) {
            $data['walkin_image'] = null;
        } else {
            $rawImages = $data['walkin_image'] ?? [];

            if (is_string($rawImages)) {
                $rawImages = filled($rawImages) ? [$rawImages] : [];
            } elseif (! is_array($rawImages)) {
                $rawImages = [];
            }

            $images = array_values(array_filter(
                array_map(fn ($path) => is_string($path) ? trim($path) : null, $rawImages),
                fn ($path) => filled($path)
            ));

            $data['walkin_image'] = $images !== [] ? $images : null;
        }

        if (filled($data['user_id'] ?? null)) {
            $data['guest_name'] = null;
            $data['guest_email'] = null;
        } else {
            $data['guest_name'] = filled($data['guest_name'] ?? null)
                ? trim((string) $data['guest_name'])
                : null;
            $data['guest_email'] = filled($data['guest_email'] ?? null)
                ? strtolower(trim((string) $data['guest_email']))
                : null;
        }

        if (blank($data['order_status'] ?? null)) {
            $data['order_status'] = $data['status'] ?? 'pending';
        }

        return $data;
    }

    protected function afterCreate(): void
    {
        $order = $this->getRecord();

        $isManualOrder = (bool) ($this->data['is_manual_order'] ?? true);
        $manualItems = $this->normalizeManualItems();

        if ($isManualOrder && $manualItems !== []) {
            try {
                DB::transaction(function () use ($order, $manualItems): void {
                    $variants = ProductVarient::query()
                        ->whereIn('id', array_keys($manualItems))
                        ->lockForUpdate()
                        ->get()
                        ->keyBy('id');

                    foreach ($manualItems as $varientId => $qty) {
                        $variant = $variants->get($varientId);

                        if (! $variant) {
                            continue;
                        }

                        if ($variant->qty < $qty) {
                            throw new \RuntimeException(
                                "Insufficient stock for variant #{$variant->id} (requested: {$qty}, available: {$variant->qty})."
                            );
                        }
                    }

                    foreach ($manualItems as $varientId => $qty) {
                        $variant = $variants->get($varientId);

                        if (! $variant) {
                            continue;
                        }

                        $variant->decrement('qty', $qty);

                        if (method_exists($order, 'orderItems')) {
                            $unitAmount = $variant->price ?? ($qty > 0 ? round((float) $order->total_amount / $qty, 2) : (float) $order->total_amount);

                            $order->orderItems()->create([
                                'product_id' => $variant->product_id,
                                'varient_id' => $variant->id,
                                'qty' => $qty,
                                'amount' => $unitAmount,
                            ]);
                        }
                    }
                });
            } catch (\Throwable $e) {
                Log::warning('Manual order stock deduction failed', [
                    'order_id' => $order->id,
                    'items' => $manualItems,
                    'error' => $e->getMessage(),
                ]);

                Notification::make()
                    ->title('Order saved, but stock was not deducted')
                    ->body($e->getMessage())
                    ->warning()
                    ->send();
            }
        }

        $order->refresh()->load(['user', 'dokan', 'orderItems.product', 'orderItems.varient']);
        $recipient = $this->resolveRecipientEmail($order);

        if (! filled($recipient)) {
            Log::warning('Manual order email skipped: empty recipient', [
                'order_id' => $order->id,
                'user_id' => $order->user_id,
                'order_guest_email' => $order->guest_email,
                'form_guest_email' => $this->data['guest_email'] ?? null,
            ]);

            return;
        }

        try {
            $mailable = new PaymentSuccessfulMail(collect([$order]));

            if (config('queue.default') === 'sync' || blank($order->user_id)) {
                Mail::to($recipient)->send($mailable);
            } else {
                Mail::to($recipient)->queue($mailable);
            }

            Log::info('Manual order email dispatched', [
                'order_id' => $order->id,
                'recipient' => $recipient,
                'mailer' => config('mail.default'),
                'queue' => config('queue.default'),
            ]);
        } catch (\Throwable $e) {
            Log::error('Failed to dispatch manual order email', [
                'order_id' => $order->id,
                'recipient' => $recipient,
                'error' => $e->getMessage(),
            ]);

            Notification::make()
                ->title('Order saved, but email failed')
                ->body($e->getMessage())
                ->warning()
                ->send();
        }
    }

    /**
     * @return array<int, int> [varient_id => total_qty]
     */
    private function normalizeManualItems(): array
    {
        $rows = $this->data['manual_items'] ?? null;
        $normalized = [];

        if (is_array($rows) && $rows !== []) {
            foreach ($rows as $row) {
                $varientId = (int) ($row['varient_id'] ?? 0);
                $qty = max(1, (int) ($row['qty'] ?? 1));

                if ($varientId > 0) {
                    $normalized[$varientId] = ($normalized[$varientId] ?? 0) + $qty;
                }
            }

            return $normalized;
        }

        $legacyId = (int) ($this->data['manual_varient_id'] ?? 0);
        if ($legacyId > 0) {
            $normalized[$legacyId] = max(1, (int) ($this->data['manual_qty'] ?? 1));
        }

        return $normalized;
    }

    private function resolveRecipientEmail(mixed $order): ?string
    {
        $email = $order->user?->email
            ?: $order->guest_email
            ?: (method_exists($order, 'recipientEmail') ? $order->recipientEmail() : null)
            ?: ($this->data['guest_email'] ?? null);

        return filled($email) ? strtolower(trim((string) $email)) : null;
    }
}