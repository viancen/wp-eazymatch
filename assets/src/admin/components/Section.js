import { Card, CardBody, CardHeader } from '@wordpress/components';

export default function Section({ title, description, children, className = '' }) {
	return (
		<Card className={`eazymatch-admin__section ${className}`} size="medium">
			{title && (
				<CardHeader>
					<div>
						<h2 className="eazymatch-admin__section-title">{title}</h2>
						{description && <p className="eazymatch-admin__section-description">{description}</p>}
					</div>
				</CardHeader>
			)}
			<CardBody className="eazymatch-admin__fields">{children}</CardBody>
		</Card>
	);
}
