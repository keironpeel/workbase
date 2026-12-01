<?php

namespace App\Http\Requests;

use App\Enums\OrganisationRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateTeamMemberRoleRequest extends FormRequest
{
    /**
     * Only owners may change member roles. The controller resolves the target
     * within the current organisation, so another tenant's member returns 404.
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
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'role' => ['required', Rule::enum(OrganisationRole::class)],
        ];
    }
}
