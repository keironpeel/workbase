<?php

namespace App\Http\Requests\Settings;

use App\Enums\OrganisationRole;
use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class OrganisationMemberUpdateRequest extends FormRequest
{
    /**
     * Only owners may change member roles. Membership of the target user is
     * checked in the controller so manipulated identifiers return a 404.
     */
    public function authorize(): bool
    {
        $organisation = $this->user()?->currentOrganisation();

        return $organisation !== null
            && Gate::forUser($this->user())->allows('manageMembers', $organisation);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, Rule>|array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(OrganisationRole::class)],
        ];
    }

    /**
     * Cross-field checks: the last owner of an organisation must not be demoted.
     *
     * @return array<int, Closure(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->has('role')) {
                    return;
                }

                $organisation = $this->user()->currentOrganisation();
                $member = $this->route('user');

                if ($organisation === null || ! $member instanceof User) {
                    return;
                }

                $currentRole = $organisation->roleOf($member);
                $newRole = OrganisationRole::from($this->string('role')->toString());

                if ($currentRole === OrganisationRole::Owner && $newRole !== OrganisationRole::Owner) {
                    $ownerCount = $organisation->users()
                        ->where('organisation_user.role', OrganisationRole::Owner->value)
                        ->count();

                    if ($ownerCount <= 1) {
                        $validator->errors()->add('role', 'An organisation must keep at least one owner.');
                    }
                }
            },
        ];
    }
}
