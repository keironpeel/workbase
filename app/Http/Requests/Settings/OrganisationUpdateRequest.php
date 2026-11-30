<?php

namespace App\Http\Requests\Settings;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Gate;

class OrganisationUpdateRequest extends FormRequest
{
    /**
     * Only owners may change organisation settings.
     */
    public function authorize(): bool
    {
        $organisation = $this->user()?->currentOrganisation();

        return $organisation !== null && Gate::forUser($this->user())->allows('update', $organisation);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, ValidationRule|array<mixed>|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
        ];
    }
}
