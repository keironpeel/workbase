<?php

namespace App\Http\Requests;

use App\Enums\OrganisationRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class StoreTeamInvitationRequest extends FormRequest
{
    /**
     * Only owners may invite new members to the organisation.
     */
    public function authorize(): bool
    {
        $organisation = $this->user()?->currentOrganisation();

        return $organisation !== null
            && Gate::forUser($this->user())->allows('manageMembers', $organisation);
    }

    /**
     * Normalise the email address before validating it.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge([
                'email' => Str::lower(trim($this->input('email'))),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'role' => ['required', Rule::enum(OrganisationRole::class)],
        ];
    }
}
