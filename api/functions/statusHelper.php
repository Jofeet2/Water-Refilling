<?php
/**
 * Order status helper utilities shared across the storefront.
 */

if (!function_exists('normalize_order_status')) {
    /**
     * Normalize raw order status values to the three-track timeline used on the storefront.
     */
    function normalize_order_status(?string $status): string
    {
        if ($status === null) {
            return 'Unknown';
        }

        $normalized = strtolower(trim($status));

        if ($normalized === '') {
            return 'Unknown';
        }

        $map = [
            'ongoing' => 'Preparing',
            'preparing' => 'Preparing',
            'order received' => 'Preparing',
            'processing' => 'Preparing',
            'out for delivery' => 'On the Way',
            'on-the-way' => 'On the Way',
            'on the way' => 'On the Way',
            'in transit' => 'On the Way',
            'completed' => 'Delivered',
            'delivered' => 'Delivered',
            'fulfilled' => 'Delivered',
            'cancelled' => 'Cancelled',
            'canceled' => 'Cancelled',
        ];

        if (isset($map[$normalized])) {
            return $map[$normalized];
        }

        return ucwords($normalized);
    }
}

if (!function_exists('get_tracking_progress_meta')) {
    /**
     * Return progress metadata (percent, bar class, timeline index) for a normalized status.
     */
    function get_tracking_progress_meta(string $normalizedStatus): array
    {
        $normalizedStatus = normalize_order_status($normalizedStatus);
        $steps = ['Preparing', 'On the Way', 'Delivered'];

        $class = 'bg-secondary';
        $percent = 5; // base percent so the bar is visible even if pending
        $stepIndex = array_search($normalizedStatus, $steps, true);

        switch ($normalizedStatus) {
            case 'Preparing':
                $percent = 33;
                $class = 'bg-warning';
                break;
            case 'On the Way':
                $percent = 66;
                $class = 'bg-info';
                break;
            case 'Delivered':
                $percent = 100;
                $class = 'bg-success';
                break;
            case 'Cancelled':
                $percent = 0;
                $class = 'bg-danger';
                $stepIndex = -1;
                break;
            default:
                // leave defaults; stepIndex might be false if status isn't part of the timeline
                break;
        }

        return [
            'percent' => $percent,
            'class' => $class,
            'step_index' => $stepIndex === false ? -1 : $stepIndex,
            'steps' => $steps,
        ];
    }
}
