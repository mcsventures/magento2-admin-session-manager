<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Console\Command;

use Magento\Framework\Console\Cli;
use Mconnect\AdminSessionManager\Model\Config;
use Mconnect\AdminSessionManager\Model\SessionReader;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento mconnect:admin-sessions:list [--all]
 */
class ListCommand extends Command
{
    private const OPTION_ALL = 'all';
    private const MAX_ROWS = 500;

    /** @var SessionReader */
    private $sessionReader;

    /** @var Config */
    private $config;

    public function __construct(SessionReader $sessionReader, Config $config, ?string $name = null)
    {
        $this->sessionReader = $sessionReader;
        $this->config = $config;
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->setName('mconnect:admin-sessions:list')
            ->setDescription('List active admin sessions (user, IP address, sign-in time, last activity).')
            ->addOption(
                self::OPTION_ALL,
                null,
                InputOption::VALUE_NONE,
                'Also list ended and expired sessions still in admin_user_session'
            );
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->config->isCliEnabled()) {
            $output->writeln('<error>The Admin Session Manager commands are disabled. Enable them with: '
                . 'bin/magento config:set mconnect_admin_session_manager/cli/enabled 1</error>');
            return Cli::RETURN_FAILURE;
        }
        $state = $input->getOption(self::OPTION_ALL) ? SessionReader::STATE_ALL : SessionReader::STATE_ACTIVE;
        $total = $this->sessionReader->count($state);
        $rows = $this->sessionReader->fetchPage($state, '', 1, self::MAX_ROWS);
        $cutoff = $this->sessionReader->getCutoff();

        $table = new Table($output);
        $table->setHeaders(['ID', 'Username', 'IP Address', 'Signed In (UTC)', 'Last Activity (UTC)', 'Status']);
        foreach ($rows as $row) {
            $table->addRow([
                (string)$row['id'],
                (string)$row['username'],
                (string)$row['ip'],
                (string)$row['created_at'],
                (string)$row['updated_at'],
                $this->sessionReader->getStatusLabel((int)$row['status'], (string)$row['updated_at'], $cutoff),
            ]);
        }
        $table->render();
        $output->writeln(sprintf(
            '%d session(s). Session lifetime: %d seconds. Admin Account Sharing: %s.',
            $total,
            $this->sessionReader->getLifetime(),
            $this->sessionReader->isAccountSharingEnabled() ? 'on' : 'off'
        ));
        if ($total > self::MAX_ROWS) {
            $output->writeln(sprintf('Only the %d most recent are shown.', self::MAX_ROWS));
        }
        return Cli::RETURN_SUCCESS;
    }
}
