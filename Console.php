<?php

declare(strict_types=1);

/**
 * @package     Localzet Console library
 * @link        https://github.com/localzet/Console
 *
 * @author      Ivan Zorin <creator@localzet.com>
 * @copyright   Copyright © 2016-2026 Localzet Group. All rights reserved.
 * @license     GNU Affero General Public License, version 3
 *
 *              This program is free software: you can redistribute it and/or modify
 *              it under the terms of the GNU Affero General Public License as
 *              published by the Free Software Foundation, either version 3 of the
 *              License, or (at your option) any later version.
 *
 *              This program is distributed in the hope that it will be useful,
 *              but WITHOUT ANY WARRANTY; without even the implied warranty of
 *              MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 *              GNU Affero General Public License for more details.
 *
 *              You should have received a copy of the GNU Affero General Public License
 *              along with this program. If not, see <https://www.gnu.org/licenses/>.
 *
 *              For any questions, please contact <support@localzet.com>
 */

namespace localzet;

use Composer\InstalledVersions;
use localzet\Console\Commands\Command;
use localzet\Console\Commands\HelpCommand;
use localzet\Console\Commands\ListCommand;
use Illuminate\Contracts\Container\Container as ContainerContract;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use ReflectionClass;
use SplFileInfo;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputDefinition;
use Symfony\Component\Console\Input\InputOption;

/**
 *
 */
class Console extends Application
{
    private ?ContainerContract $container = null;

    public function __construct(protected array $config = [], bool $installInternalCommands = true)
    {
        parent::__construct(
            $this->config['name'] ?? 'Localzet Console',
            $this->config['version'] ?? InstalledVersions::getPrettyVersion('localzet/console')
        );

        $installInternalCommands && $this->installInternalCommands();
    }

    /** Enable Laravel container integration and Laravel command discovery. */
    public function useIlluminate(ContainerContract $container): self
    {
        $this->container = $container;
        return $this;
    }

    /** Register a Laravel command with the configured container. */
    public function addIlluminateCommand(\Illuminate\Console\Command $command): ?\Symfony\Component\Console\Command\Command
    {
        if ($this->container === null) {
            throw new \LogicException('Call useIlluminate() before adding Illuminate commands.');
        }

        $command->setLaravel($this->container);
        return $this->addCommand($command);
    }

    public function installInternalCommands(): void
    {
        $this->installCommands(rtrim(InstalledVersions::getInstallPath('localzet/console'), '/') . '/src/Commands', 'localzet\\Console\\Commands');
    }

    protected function getDefaultCommands(): array
    {
        return [new HelpCommand(), new ListCommand()];
    }

    /**
     * @param string $path
     * @param string $namspace
     * @return void
     */
    public function installCommands(string $path, string $namspace = 'app\\command'): void
    {
        $dir_iterator = new RecursiveDirectoryIterator($path);
        $iterator = new RecursiveIteratorIterator($dir_iterator);
        foreach ($iterator as $file) {
            /** @var SplFileInfo $file */
            if (str_starts_with($file->getFilename(), '.')) {
                continue;
            }
            if ($file->getExtension() !== 'php') {
                continue;
            }

            // abc\def.php
            $relativePath = str_replace(str_replace('/', '\\', $path . '\\'), '', str_replace('/', '\\', $file->getPathname()));
            // app\command\abc
            $realNamespace = trim($namspace . '\\' . trim(dirname(str_replace('\\', DIRECTORY_SEPARATOR, $relativePath)), '.'), '\\');
            $realNamespace = str_replace('/', '\\', $realNamespace);
            // app\command\doc\def
            $class_name = trim($realNamespace . '\\' . $file->getBasename('.php'), '\\');
            if (!class_exists($class_name) || (!is_a($class_name, Command::class, true) && !($this->container !== null && is_a($class_name, \Illuminate\Console\Command::class, true)))) {
                continue;
            }

            $reflection = new ReflectionClass($class_name);
            if ($reflection->isAbstract()) {
                continue;
            }

            if (is_a($class_name, Command::class, true)) {
                $this->addCommand(new $class_name($this->config));
                continue;
            }

            $this->addIlluminateCommand($this->container->make($class_name));
        }
    }

    protected function getDefaultInputDefinition(): InputDefinition
    {
        $options = [
            new InputArgument('command', InputArgument::REQUIRED, 'Команда для выполнения'),
            new InputOption('--help', '-h', InputOption::VALUE_NONE, 'Отобразить справку по данной команде. Если команда не задана, отобразится справка для команды <info>help</info>.'),
            new InputOption('--quiet', '-q', InputOption::VALUE_NONE, 'Не выводить никаких сообщений'),
            new InputOption('--verbose', '-v|vv|vvv', InputOption::VALUE_NONE, 'Увеличьте уровень детализации сообщений: 1 - для обычного вывода, 2 - для более подробного вывода и 3 - для отладки.'),
            new InputOption('--version', '-V', InputOption::VALUE_NONE, 'Показать версию приложения'),
            new InputOption('--ansi', '', InputOption::VALUE_NEGATABLE, 'Принудительно вывести ANSI (--no-ansi чтобы отключить ANSI)', null),
            new InputOption('--no-interaction', '-n', InputOption::VALUE_NONE, 'Не задавайте интерактивных вопросов'),
        ];

        $hiddenOptionFlag = InputOption::class . '::HIDDEN';
        if (defined($hiddenOptionFlag)) {
            $options[] = new InputOption(
                '--show-hidden-options',
                null,
                InputOption::VALUE_NONE | constant($hiddenOptionFlag),
                'Show hidden options'
            );
        }

        return new InputDefinition($options);
    }
}
