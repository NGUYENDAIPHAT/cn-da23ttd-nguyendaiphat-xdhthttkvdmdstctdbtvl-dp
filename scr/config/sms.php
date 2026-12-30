<?php
declare(strict_types=1);

return [
    'provider' => 'twilio',
    'account_sid' => getenv('TWILIO_ACCOUNT_SID') ?: '',
    'auth_token' => getenv('TWILIO_AUTH_TOKEN') ?: '',
    'from_number' => getenv('TWILIO_FROM_NUMBER') ?: '',
];
