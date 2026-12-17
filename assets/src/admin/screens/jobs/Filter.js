import { useMemo } from '@wordpress/element';
import { __ } from '@wordpress/i18n';
import { post, useScreenData } from '../../api';
import Screen from '../../components/Screen';
import Section from '../../components/Section';
import Tree from '../../components/Tree';
import useDraft from '../../components/useDraft';

/** Vacatures › Filter: welke vacatures uit EazyMatch op de site komen. */
export default function Filter({ screen }) {
	const { data, error } = useScreenData('job');
	const source = useMemo(() => data && { filter: data.filter }, [data]);
	const [draft, update, dirty, saved] = useDraft(source);

	const save = async () => {
		await post('job', { filter: draft.filter });
		saved();
	};

	return (
		<Screen
			screen={screen}
			intro={__('Only show vacancies with these characteristics (nothing selected = all). Applies to every overview on the website.', 'wp-eazymatch')}
			loading={!data}
			error={error}
			dirty={dirty}
			onSave={save}
			needsConnection
			connected={data?.connected}
		>
			<Section title={__('Status', 'wp-eazymatch')}>
				<Tree nodes={data?.statusTree} selected={draft?.filter?.status} onChange={(status) => update({ filter: { ...draft.filter, status } })} />
			</Section>
			{(data?.competenceTree || []).map((group) => (
				<Section key={group.id} title={group.name}>
					<Tree nodes={group.children} selected={draft?.filter?.competence} onChange={(competence) => update({ filter: { ...draft.filter, competence } })} />
				</Section>
			))}
		</Screen>
	);
}
