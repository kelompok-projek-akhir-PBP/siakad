<?php

namespace App\Http\Requests\Lms;

use App\Services\Lms\RoomAccess;
use Illuminate\Support\Arr;

class UpdateTaskRequest extends StoreTaskRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $room = $this->route('lmsTask')->teaching_assignment;
        return app(RoomAccess::class)->canManage($this->user(), $room);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $task = $this->route('lmsTask');
        $rules = Arr::except(parent::rules(), ['publish', 'due_at']);
        $timestamp = strtotime((string) $this->input('due_at'));
        $unchanged = $timestamp !== false && $timestamp === $task->due_at->getTimestamp();
        $rules['due_at'] = $unchanged ? ['required', 'date'] : ['required', 'date', 'after:now'];

        if ($task->published_at !== null || $task->submissions()->exists()) {
            return Arr::only($rules, ['title', 'description', 'due_at']);
        }

        return $rules;
    }
}
