<?php

namespace App\Http\Requests;

use App\Enums\OrganisationRole;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class TeamIndexRequest extends FormRequest
{
    /**
     * Determine whether the user can view the organisation's team page.
     */
    public function authorize(): bool
    {
        $organisation = $this->user()?->currentOrganisation();

        return $organisation !== null
            && Gate::forUser($this->user())->allows('viewTeam', $organisation);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'search' => ['nullable', 'string', 'max:255'],
            'role' => ['nullable', Rule::enum(OrganisationRole::class)],
            'manager' => ['nullable', 'string', 'max:255'],
        ];
    }

    /**
     * Validate the team lead filter against the current organisation.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('manager')) {
                    return;
                }

                $manager = $this->input('manager');

                if (! is_string($manager) || $manager === '') {
                    return;
                }

                if (in_array($manager, ['me', 'unassigned'], true)) {
                    return;
                }

                if (! ctype_digit($manager)) {
                    $validator->errors()->add('manager', __('The selected team lead filter is invalid.'));

                    return;
                }

                $organisation = $this->user()?->currentOrganisation();

                if ($organisation === null || ! $organisation->memberships()->where('user_id', (int) $manager)->exists()) {
                    $validator->errors()->add('manager', __('The selected team lead does not belong to this organisation.'));
                }
            },
        ];
    }
}
