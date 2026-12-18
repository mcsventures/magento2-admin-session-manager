<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Observer;

use Magento\Backend\Block\Menu;
use Magento\Framework\App\CacheInterface;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * admin_system_config_changed_section_mconnect_admin_session_manager
 *
 * The admin menu HTML is cached (block_html, tag BACKEND_MAINMENU). Without this, the
 * Active Sessions menu item keeps showing or stays hidden after the page setting changes
 * until someone flushes the cache.
 */
class CleanMenuCache implements ObserverInterface
{
    /** @var CacheInterface */
    private $cache;

    public function __construct(CacheInterface $cache)
    {
        $this->cache = $cache;
    }

    public function execute(Observer $observer)
    {
        $this->cache->clean([Menu::CACHE_TAGS]);
    }
}
