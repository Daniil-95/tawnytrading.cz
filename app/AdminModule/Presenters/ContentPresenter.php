<?php
declare(strict_types=1);

namespace App\AdminModule\Presenters;

use App\Model\SiteContentRepository;

final class ContentPresenter extends AuthenticatedPresenter
{
	private const GROUPS = [
		'hero' => [
			'title' => 'Úvod',
			'description' => 'Texty a tlačítka v horní části hlavní stránky.',
			'forms' => [
				'hero' => [
					'title' => 'Úvodní část',
					'fields' => [
						['key' => 'home.hero.title', 'label' => 'Hlavní nadpis', 'rows' => 2],
						['key' => 'home.hero.intro', 'label' => 'Krátký popis pod nadpisem', 'rows' => 2],
						['key' => 'home.hero.primary_label', 'label' => 'Text hlavního tlačítka', 'rows' => 1],
						['key' => 'home.hero.secondary_label', 'label' => 'Text druhého tlačítka', 'rows' => 1],
					],
				],
			],
		],
		'services' => [
			'title' => 'Naše služby',
			'description' => 'Upravte nadpis a tři stávající služby. Jejich počet i pořadí jsou pevně dané.',
			'forms' => [
				'services-heading' => [
					'title' => 'Nadpis sekce',
					'fields' => [
						['key' => 'home.services.title', 'label' => 'Nadpis služeb', 'rows' => 1],
					],
				],
				'service-1' => [
					'title' => 'Služba 1 — Měření hluku',
					'fields' => [
						['key' => 'home.service.1.title', 'label' => 'Název služby', 'rows' => 1],
						['key' => 'home.service.1.intro', 'label' => 'Krátký úvod', 'rows' => 3],
						['key' => 'home.service.1.items', 'label' => 'Co služba zahrnuje (každý bod na novém řádku)', 'rows' => 7],
					],
				],
				'service-2' => [
					'title' => 'Služba 2 — Akustické studie',
					'fields' => [
						['key' => 'home.service.2.title', 'label' => 'Název služby', 'rows' => 1],
						['key' => 'home.service.2.intro', 'label' => 'Krátký úvod', 'rows' => 3],
						['key' => 'home.service.2.items', 'label' => 'Co služba zahrnuje (každý bod na novém řádku)', 'rows' => 5],
					],
				],
				'service-3' => [
					'title' => 'Služba 3 — Technická opatření',
					'fields' => [
						['key' => 'home.service.3.title', 'label' => 'Název služby', 'rows' => 1],
						['key' => 'home.service.3.intro', 'label' => 'Krátký úvod', 'rows' => 3],
						['key' => 'home.service.3.items', 'label' => 'Co služba zahrnuje (každý bod na novém řádku)', 'rows' => 5],
					],
				],
			],
		],
		'about' => [
			'title' => 'O společnosti',
			'description' => 'Nadpis a krátký text o společnosti na hlavní stránce.',
			'forms' => [
				'about' => [
					'title' => 'Text o společnosti',
					'fields' => [
						['key' => 'home.about.title', 'label' => 'Nadpis', 'rows' => 1],
						['key' => 'home.about.text', 'label' => 'Popis společnosti', 'rows' => 4],
					],
				],
			],
		],
		'contact' => [
			'title' => 'Kontakt',
			'description' => 'Kontaktní údaje a adresy zobrazené na konci hlavní stránky.',
			'forms' => [
				'contact' => [
					'title' => 'Kontaktní údaje',
					'fields' => [
						['key' => 'home.contact.title', 'label' => 'Nadpis sekce', 'rows' => 1],
						['key' => 'contact.person', 'label' => 'Kontaktní osoba', 'rows' => 1],
						['key' => 'contact.phone', 'label' => 'Telefon', 'rows' => 1],
						['key' => 'contact.email', 'label' => 'E-mail', 'rows' => 1],
						['key' => 'contact.company', 'label' => 'Název společnosti', 'rows' => 1],
						['key' => 'contact.registered_office', 'label' => 'Sídlo firmy (každá část na novém řádku)', 'rows' => 3],
						['key' => 'contact.office_name', 'label' => 'Název kanceláře', 'rows' => 1],
						['key' => 'contact.office_address', 'label' => 'Adresa kanceláře (každá část na novém řádku)', 'rows' => 3],
					],
				],
			],
		],
		'footer' => [
			'title' => 'Patička',
			'description' => 'Firemní údaje a informační text úplně dole na webu.',
			'forms' => [
				'footer' => [
					'title' => 'Firemní údaje a cookies',
					'fields' => [
						['key' => 'company.ico', 'label' => 'IČO', 'rows' => 1],
						['key' => 'company.dic', 'label' => 'DIČ', 'rows' => 1],
						['key' => 'company.registry', 'label' => 'Zápis v obchodním rejstříku', 'rows' => 2],
						['key' => 'footer.cookie_note', 'label' => 'Informace o cookies', 'rows' => 3],
					],
				],
			],
		],
	];

	public function __construct(private readonly SiteContentRepository $content)
	{
		parent::__construct();
	}

	public function renderDefault(?string $section = null): void
	{
		if ($this->getHttpRequest()->isMethod('POST')) {
			$this->saveContent();
		}

		$section ??= 'hero';
		if (!isset(self::GROUPS[$section])) {
			$this->error('Část webu nebyla nalezena.', 404);
		}

		$this->template->pageTitle = self::GROUPS[$section]['title'] . ' | TAWNY TRADING';
		$this->template->metaDescription = 'Úprava části webu: ' . self::GROUPS[$section]['title'] . '.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/admin/obsah/';
		$this->template->groups = [$section => self::GROUPS[$section]];
		$this->template->sectionUrl = $this->link(':Admin:Content:default', ['section' => $section]);
		$this->template->values = $this->content->all();
	}

	private function saveContent(): void
	{
		$post = $this->getHttpRequest()->getPost();
		$this->requireValidCsrf($post['csrf'] ?? null);
		$section = $post['section'] ?? null;
		$formId = $post['form'] ?? null;
		if (
			($post['operation'] ?? null) !== 'save'
			|| !is_string($section)
			|| !is_string($formId)
			|| !isset(self::GROUPS[$section]['forms'][$formId])
		) {
			$this->error('Neplatná sekce formuláře.', 400);
		}

		$submitted = $post['content'] ?? null;
		if (!is_array($submitted)) {
			$this->error('Neplatný obsah formuláře.', 400);
		}

		$values = [];
		foreach (self::GROUPS[$section]['forms'][$formId]['fields'] as $field) {
			$key = $field['key'];
			$value = $submitted[$key] ?? null;
			if (!is_string($value) || mb_strlen($value, 'UTF-8') > 10000) {
				$this->flashMessage('Zkontrolujte texty v této části a zkuste to znovu.', 'error');
				$this->redirectToSection($section);
			}
			$values[$key] = trim($value);
		}

		if ($section === 'contact' && !filter_var($values['contact.email'], FILTER_VALIDATE_EMAIL)) {
			$this->flashMessage('Zadejte platnou e-mailovou adresu.', 'error');
			$this->redirectToSection($section);
		}
		if ($section === 'contact' && !preg_match('/^\+?[0-9 ()-]{6,24}$/', $values['contact.phone'])) {
			$this->flashMessage('Zadejte platné telefonní číslo.', 'error');
			$this->redirectToSection($section);
		}

		$this->content->saveMany($values);
		$this->flashMessage('Změny v této části webu byly uloženy.', 'success');
		$this->redirectToSection($section);
	}

	private function redirectToSection(string $section): never
	{
		$this->redirectUrl($this->link(':Admin:Content:default', ['section' => $section]));
	}
}
