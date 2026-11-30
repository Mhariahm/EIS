{!! __('Hello,') !!}

{!! __('Someone asked to subscribe this address to the :school newsletter.', ['school' => $school]) !!}

{!! __('To confirm, open this link within :days days and click "Confirm my subscription":', ['days' => config('eis.newsletter_confirmation_days')]) !!}
{!! $url !!}

{!! __('If it was not you, ignore this email. You will not be subscribed.') !!}
