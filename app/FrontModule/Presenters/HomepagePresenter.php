<?php
declare(strict_types=1);

namespace App\FrontModule\Presenters;

use App\Common\BasePresenter;
use App\Model\ReferenceRepository;

final class HomepagePresenter extends BasePresenter
{
	public function __construct(private readonly ReferenceRepository $references)
	{
		parent::__construct();
	}

	public function renderDefault(): void
	{
		$this->template->pageTitle = 'Akustická měření a studie | TAWNY TRADING';
		$this->template->metaDescription = 'Měření hluku, akustické studie a návrhy technických opatření pro stavby i jejich okolí. TAWNY TRADING s.r.o., Praha a Kamenice.';
		$this->template->canonicalUrl = 'https://tawnytrading.cz/';
		$this->template->isAdmin = false;
		$this->template->references = $this->references->all();
	}
}
