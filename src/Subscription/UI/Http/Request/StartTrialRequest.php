<?php

namespace Subscription\UI\Http\Request;

use Illuminate\Foundation\Http\FormRequest;

class StartTrialRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'tenant_id'  => ['required', 'uuid'],
            'plan_id'    => ['required', 'uuid'],
            'trial_days' => ['required', 'integer', 'min:1'],
        ];
    }
}
