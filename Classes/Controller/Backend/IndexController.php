<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Controller\Backend;

use Psr\Http\Message\ResponseInterface;
use TYPO3\CMS\Core\FormProtection\FormProtectionFactory;
use TYPO3\CMS\Core\Http\HtmlResponse;
use TYPO3\CMS\Core\Page\PageRenderer;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Backend\Routing\UriBuilder as BackendUriBuilder;
use TYPO3\CMS\Extbase\Mvc\Controller\ActionController;
use Aistea\SiteChatbot\Indexing\PageContentExtractor;
use Aistea\SiteChatbot\Indexing\IndexService;
use Aistea\SiteChatbot\Repository\ChunkRepository;
use Aistea\SiteChatbot\Repository\DocRepository;
use Aistea\SiteChatbot\Retrieval\Retriever;

final class IndexController extends ActionController
{
    private const REGISTRY_KEY = 'site_chatbot';

    protected function initializeView($view): void
    {
        if ($view instanceof \TYPO3\CMS\Fluid\View\TemplateView) {
            $view->setTemplateRootPaths(['EXT:site_chatbot/Resources/Private/Templates/']);
            $view->setLayoutRootPaths(['EXT:site_chatbot/Resources/Private/Layouts/']);
            $view->setPartialRootPaths(['EXT:site_chatbot/Resources/Private/Partials/']);
        }
        $pageRenderer = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(PageRenderer::class);
        $pageRenderer->addCssFile('EXT:site_chatbot/Resources/Public/Css/site_chatbot_backend.css');
    }

    public function __construct(
        private readonly IndexService $indexService,
        private readonly DocRepository $docRepository,
        private readonly ChunkRepository $chunkRepository,
        private readonly Registry $registry,
        private readonly PageContentExtractor $pageContentExtractor,
        private readonly Retriever $retriever
    ) {
    }

    public function indexAction(): ResponseInterface
    {
        $this->handleQuickChipsSave();
        $this->view->assignMultiple($this->buildViewData());

        return new HtmlResponse($this->view->render());
    }

    public function reindexAction(): ResponseInterface
    {
        $this->indexService->fullReindex();
        return $this->redirect('index');
    }

    public function incrementalAction(): ResponseInterface
    {
        $this->indexService->incrementalReindex();
        return $this->redirect('index');
    }

    public function previewAction(int $pageId = 0, int $languageId = 0): ResponseInterface
    {
        $preview = null;
        if ($pageId > 0) {
            $preview = $this->pageContentExtractor->extract($pageId, $languageId);
        }
        $data = $this->buildViewData();
        $data['preview'] = $preview;
        $this->view->assignMultiple($data);
        return new HtmlResponse($this->view->render());
    }

    public function searchAction(string $q = ''): ResponseInterface
    {
        $results = [];
        $query = trim($q);
        if ($query !== '') {
            $hits = $this->retriever->search($query, 10);
            foreach ($hits as $hit) {
                $results[] = [
                    'title' => $hit->title,
                    'url' => $hit->url,
                    'score' => $hit->score,
                    'snippet' => $hit->content,
                ];
            }
        }
        $data = $this->buildViewData();
        $data['searchQuery'] = $query;
        $data['searchResults'] = $results;
        $this->view->assignMultiple($data);
        return new HtmlResponse($this->view->render());
    }

    private function buildViewData(): array
    {
        $lastIndex = (int)$this->registry->get(self::REGISTRY_KEY, 'last_index', 0);
        $lastError = (string)$this->registry->get(self::REGISTRY_KEY, 'last_error', '');
        $quickChips = (string)$this->registry->get(self::REGISTRY_KEY, 'quick_chips', '');
        $routeId = $this->getCurrentRouteIdentifier();
        $routeToken = $routeId !== '' ? $this->getFormProtection()->generateToken('route', $routeId) : '';
        $formAction = $this->buildRouteActionUri($routeId);

        return [
            'docCount' => $this->docRepository->countAll(),
            'chunkCount' => $this->chunkRepository->countAll(),
            'lastIndex' => $lastIndex,
            'lastError' => $lastError,
            'latestDocs' => $this->docRepository->findLatest(10),
            'latestChunks' => $this->chunkRepository->findLatest(10),
            'searchQuery' => '',
            'searchResults' => [],
            'preview' => null,
            'quickChips' => $quickChips,
            'routeToken' => $routeToken,
            'formAction' => $formAction,
        ];
    }

    private function getFormProtection()
    {
        $factory = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(FormProtectionFactory::class);
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;

        if (method_exists($factory, 'createFromRequest') && $request instanceof \Psr\Http\Message\ServerRequestInterface) {
            return $factory->createFromRequest($request);
        }
        if (method_exists(FormProtectionFactory::class, 'get')) {
            return FormProtectionFactory::get();
        }
        if (method_exists($factory, 'getFormProtection')) {
            return $factory->getFormProtection();
        }
        if (method_exists(FormProtectionFactory::class, 'create')) {
            return FormProtectionFactory::create();
        }
        if (method_exists($factory, 'create')) {
            return $factory->create();
        }

        throw new \RuntimeException('No compatible FormProtectionFactory method available.');
    }

    private function handleQuickChipsSave(): void
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!$request instanceof \Psr\Http\Message\ServerRequestInterface) {
            return;
        }
        if (strtoupper($request->getMethod()) !== 'POST') {
            return;
        }
        $data = $request->getParsedBody();
        if (!is_array($data) || !array_key_exists('quickChips', $data)) {
            return;
        }
        $raw = trim((string)$data['quickChips']);
        $this->registry->set(self::REGISTRY_KEY, 'quick_chips', $raw);
        $this->registry->set(self::REGISTRY_KEY, 'last_error', '');
    }

    private function getCurrentRouteIdentifier(): string
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!$request instanceof \Psr\Http\Message\ServerRequestInterface) {
            return '';
        }
        $route = $request->getAttribute('route');
        if ($route instanceof \TYPO3\CMS\Backend\Routing\Route) {
            return (string)$route->getOption('_identifier');
        }
        return '';
    }

    private function buildRouteActionUri(string $routeId): string
    {
        if ($routeId === '') {
            return '';
        }
        try {
            $uriBuilder = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(BackendUriBuilder::class);
            return (string)$uriBuilder->buildUriFromRoute($routeId, ['action' => 'index']);
        } catch (\Throwable) {
            return '';
        }
    }
}
