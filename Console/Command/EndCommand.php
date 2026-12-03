<?php
declare(strict_types=1);

namespace Mconnect\AdminSessionManager\Console\Command;

use Magento\Framework\Console\Cli;
use Mconnect\AdminSessionManager\Model\Config;
use Mconnect\AdminSessionManager\Model\SessionReader;
use Mconnect\AdminSessionManager\Model\SessionTerminator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * bin/magento mconnect:admin-sessions:end --id=N | --user=USERNAME | --all
 */
class EndCommand extends Command
{
    private const OPTION_ID = 'id';
    private const OPTION_USER = 'user';
    private const OPTION_ALL = 'all';
    private const ACTOR = 'cli';

    /** @var SessionReader */
    private $sessionReader;

    /** @var SessionTerminator */
    private $terminator;

    /** @var Config */
    private $config;

    public function __construct(
        SessionReader $sessionReader,
        SessionTerminator $terminator,
        Config $config,
        ?string $name = null
    ) {
        $this->sessionReader = $sessionReader;
        $this->terminator = $terminator;
        $this->config = $config;
        parent::__construct($name);
    }

    protected function configure(): void
    {
        $this->setName('mconnect:admin-sessions:end')
            ->setDescription('End admin sessions: one session (--id), all sessions of one admin user (--user) or every session (--all).')
            ->addOption(self::OPTION_ID, null, InputOption::VALUE_REQUIRED, 'Session ID from mconnect:admin-sessions:list')
            ->addOption(self::OPTION_USER, null, InputOption::VALUE_REQUIRED, 'Admin username')
            ->addOption(self::OPTION_ALL, null, InputOption::VALUE_NONE, 'End every open admin session');
        parent::configure();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$this->config->isCliEnabled()) {
            $output->writeln('<error>The Admin Session Manager commands are disabled. Enable them with: '
                . 'bin/magento config:set mconnect_admin_session_manager/cli/enabled 1</error>');
            return Cli::RETURN_FAILURE;
        }

        $id = (string)$input->getOption(self::OPTION_ID);
        $user = (string)$input->getOption(self::OPTION_USER);
        $all = (bool)$input->getOption(self::OPTION_ALL);
        $chosen = (int)($id !== '') + (int)($user !== '') + (int)$all;
        if ($chosen !== 1) {
            $output->writeln('<error>Use exactly one of --id, --user or --all.</error>');
            return Cli::RETURN_FAILURE;
        }

        if ($all) {
            $count = $this->terminator->endAllSessions([], self::ACTOR);
            $output->writeln(sprintf('<info>%d session(s) ended.</info>', $count));
            return Cli::RETURN_SUCCESS;
        }

        if ($user !== '') {
            $userId = $this->sessionReader->getUserIdByUsername($user);
            if ($userId === null) {
                $output->writeln(sprintf('<error>No admin user with username "%s".</error>', $user));
                return Cli::RETURN_FAILURE;
            }
            $count = $this->terminator->endUserSessions($userId, [], self::ACTOR);
            $output->writeln(sprintf('<info>%d session(s) ended for %s.</info>', $count, $user));
            return Cli::RETURN_SUCCESS;
        }

        if (!ctype_digit($id) || (int)$id <= 0) {
            $output->writeln('<error>--id must be a positive number.</error>');
            return Cli::RETURN_FAILURE;
        }
        if ($this->terminator->endSession((int)$id, 0, self::ACTOR)) {
            $output->writeln(sprintf('<info>Session %d ended.</info>', (int)$id));
        } else {
            $output->writeln(sprintf('Session %d was not active, nothing changed.', (int)$id));
        }
        return Cli::RETURN_SUCCESS;
    }
}
