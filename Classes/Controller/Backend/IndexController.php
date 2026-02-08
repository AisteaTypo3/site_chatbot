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
use Aistea\SiteChatbot\Utility\MaskSourceSuggester;

final class IndexController extends ActionController
{
    private const REGISTRY_KEY = 'site_chatbot';
    private bool $addIndexSourceRow = false;

    protected function initializeView($view): void
    {
        if ($view instanceof \TYPO3\CMS\Fluid\View\TemplateView) {
            $view->setTemplateRootPaths(['EXT:site_chatbot/Resources/Private/Templates/']);
            $view->setLayoutRootPaths(['EXT:site_chatbot/Resources/Private/Layouts/']);
            $view->setPartialRootPaths(['EXT:site_chatbot/Resources/Private/Partials/']);
        }
        $pageRenderer = \TYPO3\CMS\Core\Utility\GeneralUtility::makeInstance(PageRenderer::class);
        $pageRenderer->addCssFile('EXT:site_chatbot/Resources/Public/Css/site_chatbot_backend.css');
        $pageRenderer->addJsFile('EXT:site_chatbot/Resources/Public/Js/site_chatbot_backend.js');
    }

    public function __construct(
        private readonly IndexService $indexService,
        private readonly DocRepository $docRepository,
        private readonly ChunkRepository $chunkRepository,
        private readonly Registry $registry,
        private readonly PageContentExtractor $pageContentExtractor,
        private readonly Retriever $retriever,
        private readonly MaskSourceSuggester $maskSourceSuggester
    ) {
    }

    public function indexAction(): ResponseInterface
    {
        $this->handleQuickChipsSave();
        $this->handleIndexSourcesSave();
        $data = $this->buildViewData();
        $this->applySearchAndPreview($data);
        $this->view->assignMultiple($data);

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
        $indexSources = $this->getIndexSources();
        if ($this->addIndexSourceRow) {
            $indexSources[] = [
                'table' => '',
                'fields' => '',
                'pidField' => 'pid',
                'pidList' => '',
                'targetPageIds' => '',
                'languageField' => 'sys_language_uid',
                'contextLabel' => '',
                'parentTable' => '',
                'parentField' => '',
                'parentTableField' => '',
            ];
        }
        if ($indexSources === []) {
            $indexSources = [[
                'table' => '',
                'fields' => '',
                'pidField' => 'pid',
                'pidList' => '',
                'targetPageIds' => '',
                'languageField' => 'sys_language_uid',
                'contextLabel' => '',
                'parentTable' => '',
                'parentField' => '',
                'parentTableField' => '',
            ]];
        }
        $maskSuggestions = $this->maskSourceSuggester->suggest();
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
            'indexSources' => $indexSources,
            'maskSuggestions' => $maskSuggestions,
            'routeToken' => $routeToken,
            'formAction' => $formAction,
        ];
    }

    private function applySearchAndPreview(array &$data): void
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!$request instanceof \Psr\Http\Message\ServerRequestInterface) {
            return;
        }
        $queryParams = $request->getQueryParams();
        $q = trim((string)($queryParams['q'] ?? ''));
        if ($q !== '') {
            $hits = $this->retriever->search($q, 10);
            $results = [];
            foreach ($hits as $hit) {
                $results[] = [
                    'title' => $hit->title,
                    'url' => $hit->url,
                    'score' => $hit->score,
                    'snippet' => $hit->content,
                ];
            }
            $data['searchQuery'] = $q;
            $data['searchResults'] = $results;
        }

        $pageId = (int)($queryParams['pageId'] ?? 0);
        $languageId = (int)($queryParams['languageId'] ?? 0);
        if ($pageId > 0) {
            $data['preview'] = $this->pageContentExtractor->extract($pageId, $languageId);
        }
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

    private function handleIndexSourcesSave(): void
    {
        $request = $GLOBALS['TYPO3_REQUEST'] ?? null;
        if (!$request instanceof \Psr\Http\Message\ServerRequestInterface) {
            return;
        }
        if (strtoupper($request->getMethod()) !== 'POST') {
            return;
        }
        $data = $request->getParsedBody();
        if (!is_array($data) || !array_key_exists('indexSources', $data)) {
            return;
        }
        if (isset($data['indexSourcesAdd'])) {
            $this->addIndexSourceRow = true;
            return;
        }
        $deleteIndex = null;
        if (isset($data['indexSourcesDelete'])) {
            $deleteIndex = (int)$data['indexSourcesDelete'];
        }
        $rows = $data['indexSources'];
        if (!is_array($rows)) {
            return;
        }
        $clean = [];
        foreach ($rows as $key => $row) {
            if ($deleteIndex !== null && (int)$key === $deleteIndex) {
                continue;
            }
            if (!is_array($row)) {
                continue;
            }
            $table = trim((string)($row['table'] ?? ''));
            $fields = trim((string)($row['fields'] ?? ''));
            if ($table === '' || $fields === '') {
                continue;
            }
            $clean[] = [
                'table' => $table,
                'fields' => $fields,
                'pidField' => trim((string)($row['pidField'] ?? 'pid')),
                'pidList' => trim((string)($row['pidList'] ?? '')),
                'targetPageIds' => trim((string)($row['targetPageIds'] ?? '')),
                'languageField' => trim((string)($row['languageField'] ?? 'sys_language_uid')),
                'contextLabel' => trim((string)($row['contextLabel'] ?? '')),
                'parentTable' => trim((string)($row['parentTable'] ?? '')),
                'parentField' => trim((string)($row['parentField'] ?? '')),
                'parentTableField' => trim((string)($row['parentTableField'] ?? '')),
            ];
        }
        $this->registry->set(self::REGISTRY_KEY, 'index_sources', json_encode($clean, JSON_THROW_ON_ERROR));
        $this->registry->set(self::REGISTRY_KEY, 'last_error', '');
    }

    private function getIndexSources(): array
    {
        $raw = (string)$this->registry->get(self::REGISTRY_KEY, 'index_sources', '');
        if ($raw === '') {
            return [];
        }
        $data = json_decode($raw, true);
        return is_array($data) ? $data : [];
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
