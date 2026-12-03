<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Model\SiteContentRepository;

final class ContentPresenter extends AuthenticatedPresenter
{
	private const GROUPS = [
		[
			'title' => 'Úvodní stránka',
			'fields' => [
				['key' => 'home.hero.title', 'label' => 'Titulek úvodní sekce', 'rows' => 2],
				['key' => 'home.hero.intro', 'label' => 'Krátký popis úvodní sekce', 'rows' => 2],
				['key' => 'home.hero.primary_label', 'label' => 'Text hlavního tlačítka', 'rows' => 1],
				['key' => 'home.hero.secondary_label', 'label' => 'Text vedlejšího tlačítka', 'rows' => 1],
				['key' => 'home.services.title', 'label' => 'Nadpis služeb', 'rows' => 1],
				['key' => 'home.about.title', 'label' => 'Nadpis o společnosti', 'rows' => 1],
				['key' => 'home.about.text', 'label' => 'Text o společnosti', 'rows' => 4],
				['key' => 'home.references.title', 'label' => 'Nadpis referencí', 'rows' => 1],
				['key' => 'home.contact.title', 'label' => 'Nadpis kontaktu', 'rows' => 1],
				['key' => 'legal.title', 'label' => 'Nadpis stránky GDPR', 'rows' => 1],
			],
		],
		[
			'title' => 'Služby',
			'fields' => [
				['key' => 'home.service.1.title', 'label' => 'Služba 1 — název', 'rows' => 1],
				['key' => 'home.service.1.intro', 'label' => 'Služba 1 — úvodní text', 'rows' => 3],
				['key' => 'home.service.1.items', 'label' => 'Služba 1 — položky (každá na novém řádku)', 'rows' => 7],
				['key' => 'home.service.2.title', 'label' => 'Služba 2 — název', 'rows' => 1],
				['key' => 'home.service.2.intro', 'label' => 'Služba 2 — úvodní text', 'rows' => 3],
				['key' => 'home.service.2.items', 'label' => 'Služba 2 — položky (každá na novém řádku)', 'rows' => 5],
				['key' => 'home.service.3.title', 'label' => 'Služba 3 — název', 'rows' => 1],
				['key' => 'home.service.3.intro', 'label' => 'Služba 3 — úvodní text', 'rows' => 3],
				['key' => 'home.service.3.items', 'label' => 'Služba 3 — položky (každá na novém řádku)', 'rows' => 5],
			],
		],
		[
			'title' => 'Kontakty a firemní údaje',
			'fields' => [
				['key' => 'contact.person', 'label' => 'Kontaktní osoba', 'rows' => 1],
				['key' => 'contact.phone', 'label' => 'Telefon', 'rows' => 1],
				['key' => 'contact.email', 'label' => 'E-mail', 'rows' => 1],
				['key' => 'contact.company', 'label' => 'Název společnosti', 'rows' => 1],
				['key' => 'contact.registered_office', 'label' => 'Sídlo (každá část na novém řádku)', 'rows' => 3],
				['key' => 'contact.office_name', 'label' => 'Název kanceláře', 'rows' => 1],
				['key' => 'contact.office_address', 'label' => 'Adresa kanceláře (každá část na novém řádku)', 'rows' => 3],
				['key' => 'company.ico', 'label' => 'IČO', 'rows' => 1],
				['key' => 'company.dic', 'label' => 'DIČ', 'rows' => 1],
				['key' => 'company.registry', 'label' => 'Zápis v obchodním rejstříku', 'rows' => 2],
				['key' => 'footer.cookie_note', 'label' => 'Text o cookies v patičce', 'rows' => 3],
			],
		],
	];

	public function __construct(private readonly SiteContentRepository $content)
	{
		parent::__construct();
	}

	public function renderDefault(): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->saveContent();
		}

		$this->template->pageTitle = 'Obsah a kontakty | TAWNY TRADING';
		$this->template->metaDescription = 'Úprava textů a kontaktních údajů webu.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/obsah/';
		$this->template->groups = self::GROUPS;
		$this->template->values = $this->content->all();
	}

	private function saveContent(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);
		$submitted = $post['content'] ?? null;
		if (!is_array($submitted)) {
			$this->error('Neplatný obsah formuláře.', 400);
		}

		$values = [];
		foreach (self::GROUPS as $group) {
			foreach ($group['fields'] as $field) {
				$key = $field['key'];
				$value = $submitted[$key] ?? null;
				if (!is_string($value) || mb_strlen($value, 'UTF-8') > 10000) {
					$this->flashMessage('Některá položka je neplatná nebo příliš dlouhá.', 'error');
					$this->redirect(':Admin:Content:default');
				}
				$values[$key] = trim($value);
			}
		}

		if (!filter_var($values['contact.email'], FILTER_VALIDATE_EMAIL)) {
			$this->flashMessage('Zadejte platnou e-mailovou adresu.', 'error');
			$this->redirect(':Admin:Content:default');
		}
		if (!preg_match('/^\+?[0-9 ()-]{6,24}$/', $values['contact.phone'])) {
			$this->flashMessage('Zadejte platné telefonní číslo.', 'error');
			$this->redirect(':Admin:Content:default');
		}

		$this->content->saveMany($values);
		$this->flashMessage('Obsah webu byl uložen.', 'success');
		$this->redirect(':Admin:Content:default');
	}
}
