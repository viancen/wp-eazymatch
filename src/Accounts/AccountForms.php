<?php

declare(strict_types=1);

namespace EazyMatch\WordPress\Accounts;

/**
 * De accountformulieren uit het beheer, opgeslagen zoals in 7.x:
 *
 * - `emol_forminstances`: ['lastId' => 6, 'instances' => ['form1' => ['id' => 1, 'formType' => …, 'label' => …]]]
 * - `emol_forminstance{id}`: de velden van formulier {id}.
 *
 * Zonder formulieren maakt de plugin de standaardset van 7.x aan (persoonsgegevens, vaardigheden,
 * opleidingen, werkervaring, documenten en matchprofiel).
 */
final class AccountForms
{
    private const OPTION = 'emol_forminstances';

    /** @return array{lastId: int, instances: array<string, array{id: int, formType: string, label: string}>} */
    public function all(): array
    {
        $saved = get_option(self::OPTION, false);
        if (! is_array($saved) || ! isset($saved['instances']) || ! is_array($saved['instances'])) {
            $saved = ['lastId' => 0, 'instances' => []];
        }
        $saved['lastId'] = (int) ($saved['lastId'] ?? 0);

        return $saved;
    }

    /** @return list<int> */
    public function ids(): array
    {
        $ids = [];
        foreach ($this->all()['instances'] as $instance) {
            if (($instance['formType'] ?? '') === CandidateProfileForm::TYPE) {
                $ids[] = (int) $instance['id'];
            }
        }

        return $ids;
    }

    public function get(int $id): ?CandidateProfileForm
    {
        $instance = $this->all()['instances']['form' . $id] ?? null;
        if (! is_array($instance)) {
            return null;
        }
        $config = get_option(self::OPTION . $id, []);

        return new CandidateProfileForm(is_array($config) ? array_values($config) : [], html_entity_decode((string) ($instance['label'] ?? ''), ENT_QUOTES));
    }

    /** @param list<array<string, mixed>> $fields */
    public function save(?int $id, string $label, array $fields): int
    {
        $all = $this->all();
        if ($id === null || ! isset($all['instances']['form' . $id])) {
            $id = ++$all['lastId'];
        }
        $all['instances']['form' . $id] = ['id' => $id, 'formType' => CandidateProfileForm::TYPE, 'label' => $label];
        update_option(self::OPTION, $all);
        update_option(self::OPTION . $id, array_values($fields));

        return $id;
    }

    public function delete(int $id): void
    {
        $all = $this->all();
        unset($all['instances']['form' . $id]);
        update_option(self::OPTION, $all);
        delete_option(self::OPTION . $id);
    }

    /** De standaardformulieren van 7.x (`tempFormConfig`), als er nog geen zijn. */
    public function ensureDefaults(): void
    {
        if ($this->ids() !== []) {
            return;
        }
        $this->save(null, __('Personal details', 'wp-eazymatch'), array_map(static fn (string $id): array => $id === 'firstname' ? ['id' => $id, 'allowBlank' => false] : ['id' => $id], [
            'gender', 'birthday', 'firstname', 'combinedlastname', 'phonenumber', 'emailaddress', 'address', 'available', 'availablefrom', 'availableto', 'title', 'picture', 'cv',
        ]));
        $this->save(null, __('Courses and knowledge', 'wp-eazymatch'), [['id' => 'skill', 'label' => __('Courses and knowledge', 'wp-eazymatch')]]);
        $this->save(null, __('Education', 'wp-eazymatch'), [['id' => 'schooling']]);
        $this->save(null, __('Work experience', 'wp-eazymatch'), [['id' => 'experience', 'label' => __('Relevant work experience and other activities', 'wp-eazymatch')]]);
        $this->save(null, __('My documents', 'wp-eazymatch'), [['id' => 'identification', 'label' => __('My documents', 'wp-eazymatch')]]);
        $this->save(null, __('Match profile', 'wp-eazymatch'), [
            ['id' => 'applicantphase'],
            ['id' => 'applicantstatus', 'treeroot_id' => 4],
            ['id' => 'applicantvaluestatus'],
            ['id' => 'competence', 'treeroot_id' => 2],
            ['id' => 'competence', 'treeroot_id' => 133],
        ]);
    }
}
