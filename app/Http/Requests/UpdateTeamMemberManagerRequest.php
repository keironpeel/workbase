<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class UpdateTeamMemberManagerRequest extends FormRequest
{
    /**
     * Owners and managers may assign team leads, subject to target rules
     * enforced by the membership policy in the controller.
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
     * The team lead is addressed by user id at the HTTP boundary; the
     * controller translates it to the membership row that stores the link.
     *
     * @return array<string, array<int, ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'manager_user_id' => ['nullable', 'integer', 'min:1'],
        ];
    }
}
