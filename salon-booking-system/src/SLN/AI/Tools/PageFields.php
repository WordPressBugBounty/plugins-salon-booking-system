<?php

/**
 * Tools on the admin page the AI panel is open on (SLN_AI_PageContext).
 */
class SLN_AI_Tools_GetPageFields extends SLN_AI_Tools_Abstract
{
	public function getName()
	{
		return 'get_page_fields';
	}

	public function getTier()
	{
		return 'guidance';
	}

	public function preview(array $arguments)
	{
		$page = SLN_AI_PageContext::current();
		if (! $page) {
			return new WP_Error('sln_ai_no_page', 'No admin page is open with the assistant.');
		}
		$section = isset($arguments['section']) ? sanitize_text_field((string) $arguments['section']) : '';
		$fields  = $page->fieldsOf($section);
		$lines   = array();
		foreach ($fields as $field) {
			$lines[] = ( $field['section'] !== '' ? '[' . $field['section'] . '] ' : '' ) . SLN_AI_PageContext::fieldLine($field);
		}

		return array(
			'ok'         => true,
			'tool'       => $this->getName(),
			'tier'       => $this->getTier(),
			'guidance'   => true,
			'internal'   => true,
			'summary'    => '',
			'model_data' => array(
				'sections' => $page->sections(),
				'fields'   => $lines ? $lines : array('No field matches this section. Sections: ' . implode(', ', $page->sections())),
			),
		);
	}

	public function apply(array $arguments)
	{
		return new WP_Error('sln_ai_guidance_only', __('This tool does not change anything.', 'salon-booking-system'));
	}

	public function restore($previous)
	{
		return new WP_Error('sln_ai_guidance_only', __('This tool does not change anything.', 'salon-booking-system'));
	}
}

/**
 * Proposes changes to fields of the open page. Nothing is saved here: the
 * panel fills the page's form and saves it with the page's own Save button
 * (REST /ai-setup/page-apply records the outcome and the undo).
 */
class SLN_AI_Tools_ProposePageChanges extends SLN_AI_Tools_Abstract
{
	public function getName()
	{
		return 'propose_page_changes';
	}

	public function getTier()
	{
		return 'confirm';
	}

	public function preview(array $arguments)
	{
		$page = SLN_AI_PageContext::current();
		if (! $page) {
			return new WP_Error('sln_ai_no_page', 'No admin page is open with the assistant: use the other tools.');
		}
		$changes = $page->validateChanges(isset($arguments['changes']) ? $arguments['changes'] : null);
		if (is_wp_error($changes)) {
			return $changes;
		}

		$lines = array();
		foreach ($changes as $change) {
			$lines[] = sprintf('%s: %s → %s', $change['label'], $change['before_label'], $change['after_label']);
		}
		$data = $page->toArray();

		return array(
			'ok'        => true,
			'tool'      => $this->getName(),
			'tier'      => $this->getTier(),
			'summary'   => implode("\n", $lines),
			'changes'   => $changes,
			'page_key'  => $page->key(),
			'shop'      => $data['shop'],
			'arguments' => array(
				'changes' => array_map(
					function ($c) {
						return array('field' => $c['field'], 'value' => $c['after']);
					},
					$changes
				),
				'reason'  => isset($arguments['reason']) ? sanitize_text_field((string) $arguments['reason']) : '',
			),
		);
	}

	/**
	 * The page saves these changes, never the server.
	 */
	public function apply(array $arguments)
	{
		return new WP_Error(
			'sln_ai_page_apply',
			__('This change is saved by the page itself: use “Apply and save” on the page where it was proposed.', 'salon-booking-system'),
			array('status' => 400)
		);
	}

	public function restore($previous)
	{
		return new WP_Error(
			'sln_ai_page_undo',
			__('Open the page where the change was made and use “Undo change” there.', 'salon-booking-system'),
			array('status' => 400)
		);
	}
}
