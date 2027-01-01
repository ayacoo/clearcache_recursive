<?php

namespace Ayacoo\ClearCacheRecursive\EventListener;

use TYPO3\CMS\Backend\Routing\Exception\RouteNotFoundException;
use TYPO3\CMS\Backend\Routing\UriBuilder;
use TYPO3\CMS\Backend\Template\Components\ButtonBar;
use TYPO3\CMS\Backend\Template\Components\Buttons\LinkButton;
use TYPO3\CMS\Backend\Template\Components\ModifyButtonBarEvent;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Imaging\IconFactory;
use TYPO3\CMS\Core\Imaging\IconSize;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Utility\MathUtility;

class ModifyButtonBarEventListener
{
    public function __invoke(ModifyButtonBarEvent $event): void
    {
        if (!$this->isSubpagesClearCacheEnabled()) {
            return;
        }

        $request = $GLOBALS['TYPO3_REQUEST'];
        $buttons = $event->getButtons();
        $pageUid = ($request->getQueryParams()['id'] ?? $request->getParsedBody()['id'] ?? 0);
        // Other modules use "id" for different identifiers, e.g. "1:/user_upload/" in the file list
        if (MathUtility::canBeInterpretedAsInteger($pageUid) && (int)$pageUid > 0) {
            $button = $this->makeCacheButton($event->getButtonBar(), (int) $pageUid);
            if (!isset($buttons[ButtonBar::BUTTON_POSITION_RIGHT][1])) {
                $buttons[ButtonBar::BUTTON_POSITION_RIGHT][1] = [];
            }
            array_splice($buttons[ButtonBar::BUTTON_POSITION_RIGHT][1], 1, 0, [$button]);
            $event->setButtons($buttons);
        }
    }


    /**
     * @param ButtonBar $buttonBar
     * @param int $pageUid
     * @return LinkButton
     * @throws RouteNotFoundException
     */
    protected function makeCacheButton(ButtonBar $buttonBar, int $pageUid): LinkButton
    {
        $title = $this->getLanguageService()->sL('LLL:EXT:clearcache_recursive/Resources/Private/Language/locallang.xlf:clearcache.button.title');

        $iconFactory = GeneralUtility::makeInstance(IconFactory::class);
        $iconMarkup = $iconFactory->getIcon('clearCacheRecursive', IconSize::SMALL)->render('inline');
        $button = $buttonBar->makeLinkButton();
        $button->setIcon(
            $iconFactory->getIcon('clearCacheRecursive', IconSize::SMALL)->setMarkup($iconMarkup)
        );
        $button->setTitle($title);

        $uriBuilder = GeneralUtility::makeInstance(UriBuilder::class);
        $uri = $uriBuilder->buildUriFromRoute(
            'clearCacheRecursive',
            ['uid' => $pageUid]
        );
        $button->setHref($uri);

        return $button;
    }

    /**
     * @return bool
     */
    protected function isSubpagesClearCacheEnabled(): bool
    {
        return $this->getBackendUser()->isAdmin() || ($this->getBackendUser()->getTSConfig()['options.']['clearCache.']['subpages'] ?? false);
    }

    /**
     * @return BackendUserAuthentication
     */
    protected function getBackendUser(): BackendUserAuthentication
    {
        return $GLOBALS['BE_USER'];
    }

    /**
     * Returns LanguageService
     *
     * @return LanguageService
     */
    protected function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}