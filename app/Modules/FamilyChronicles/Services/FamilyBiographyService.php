<?php

declare(strict_types=1);

namespace App\Modules\FamilyChronicles\Services;

use App\Modules\FamilyChronicles\Models\BiographyAnswer;
use App\Modules\FamilyChronicles\Models\BiographyAttachment;
use App\Modules\FamilyChronicles\Models\FamilyClaim;
use App\Modules\FamilyChronicles\Models\FamilyLifeEvent;
use App\Modules\FamilyChronicles\Models\FamilyPerson;
use App\Modules\FamilyChronicles\Models\FamilyRelationship;

final class FamilyBiographyService
{
    public function __construct(
        private readonly QuestionBank $questions,
    ) {}

    /** @return array<string, mixed> */
    public function build(int $userId, FamilyPerson $person): array
    {
        /** @var \Illuminate\Database\Eloquent\Collection<int, BiographyAnswer> $answers */
        $answers = BiographyAnswer::query()
            ->with('attachments')
            ->where('user_id', $userId)
            ->where('family_person_id', $person->id)
            ->whereNotNull('text')
            ->where('text', '!=', '')
            ->orderBy('answered_at')
            ->orderBy('id')
            ->get();

        /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyLifeEvent> $events */
        $events = FamilyLifeEvent::query()
            ->with(['people', 'attachments'])
            ->where('user_id', $userId)
            ->whereHas('people', static fn ($query) => $query->where('family_people.id', $person->id))
            ->orderByRaw('occurred_year is null')
            ->orderBy('occurred_year')
            ->orderBy('occurred_on')
            ->orderBy('id')
            ->get();

        /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyClaim> $claims */
        $claims = FamilyClaim::query()
            ->with(['author', 'lifeEvent'])
            ->where('user_id', $userId)
            ->where('subject_person_id', $person->id)
            ->orderBy('id')
            ->get();

        /** @var \Illuminate\Database\Eloquent\Collection<int, FamilyRelationship> $relationships */
        $relationships = FamilyRelationship::query()
            ->with(['person', 'relatedPerson'])
            ->where('user_id', $userId)
            ->where(static fn ($query) => $query
                ->where('family_person_id', $person->id)
                ->orWhere('related_person_id', $person->id))
            ->orderBy('id')
            ->get();

        return [
            'schema_version' => 1,
            'exported_at' => now()->toIso8601String(),
            'person' => $this->personPayload($person),
            'relationships' => $relationships->map(
                fn (FamilyRelationship $relationship): array => $this->relationshipPayload($relationship, $person->id),
            )->values()->all(),
            'events' => $events->map(fn (FamilyLifeEvent $event): array => $this->eventPayload($event))->values()->all(),
            'claims' => $claims->map(fn (FamilyClaim $claim): array => $this->claimPayload($claim))->values()->all(),
            'answers' => $answers->map(fn (BiographyAnswer $answer): array => $this->answerPayload($answer))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function personPayload(FamilyPerson $person): array
    {
        return [
            'id' => $person->id,
            'name' => $person->name,
            'birth_date' => $person->birth_date?->format('Y-m-d'),
            'birth_year' => $person->birth_year,
            'gender' => $person->gender,
            'birth_place' => $person->birth_place,
            'residence' => $person->residence,
            'occupation' => $person->occupation,
            'profile_notes' => $person->profile_notes,
            'locale' => $person->locale,
        ];
    }

    /** @return array<string, mixed> */
    private function relationshipPayload(FamilyRelationship $relationship, int $personId): array
    {
        $direct = $relationship->family_person_id === $personId;
        $related = $direct ? $relationship->relatedPerson : $relationship->person;
        $type = $direct ? $relationship->relationship : $relationship->inverse_relationship;

        return [
            'related_person_id' => $related->id,
            'related_person_name' => $related->name,
            'relationship' => $type,
            'relationship_label' => FamilyRelationshipService::LABELS[$type],
            'notes' => $relationship->notes,
        ];
    }

    /** @return array<string, mixed> */
    private function eventPayload(FamilyLifeEvent $event): array
    {
        return [
            'id' => $event->id,
            'title' => $event->title,
            'event_type' => $event->event_type,
            'occurred_on' => $event->occurred_on?->format('Y-m-d'),
            'occurred_year' => $event->occurred_year,
            'date_precision' => $event->date_precision,
            'place' => $event->place,
            'description' => $event->description,
            'confidence' => $event->confidence,
            'people' => $event->people->map(static fn (FamilyPerson $participant): array => [
                'id' => $participant->id,
                'name' => $participant->name,
            ])->values()->all(),
            'attachments' => $event->attachments->map(fn (BiographyAttachment $attachment): array => $this->attachmentPayload($attachment))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function claimPayload(FamilyClaim $claim): array
    {
        return [
            'id' => $claim->id,
            'topic' => $claim->topic,
            'statement' => $claim->statement,
            'author_person_id' => $claim->author_person_id,
            'author_name' => $claim->author?->name,
            'family_life_event_id' => $claim->family_life_event_id,
            'source_type' => $claim->source_type,
            'source_reference' => $claim->source_reference,
            'confidence' => $claim->confidence,
            'status' => $claim->status,
        ];
    }

    /** @return array<string, mixed> */
    private function answerPayload(BiographyAnswer $answer): array
    {
        $question = $this->questions->find($answer->question_key);

        return [
            'question_key' => $answer->question_key,
            'question' => $question['text'] ?? null,
            'category' => $question['category'] ?? null,
            'life_stage' => $question['stage'] ?? null,
            'status' => $answer->status,
            'text' => $answer->text,
            'answered_at' => $answer->answered_at?->toIso8601String(),
            'updated_at' => $answer->updated_at?->toIso8601String(),
            'attachments' => $answer->attachments->map(fn (BiographyAttachment $attachment): array => $this->attachmentPayload($attachment))->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function attachmentPayload(BiographyAttachment $attachment): array
    {
        return [
            'id' => $attachment->id,
            'name' => $attachment->original_name,
            'mime_type' => $attachment->mime_type,
            'size' => $attachment->size,
            'sha256' => $attachment->sha256,
            'caption' => $attachment->caption,
            'download_url' => route('family-chronicles.attachments.download', $attachment, false),
        ];
    }
}
