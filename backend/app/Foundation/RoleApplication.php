<?php

namespace App\Foundation;

use Illuminate\Foundation\Application;
use Illuminate\Support\Env;
use Symfony\Component\Console\Input\ArgvInput;

class RoleApplication extends Application
{
    public function selectRoleEnvironment(): void
    {
        $input = $this->runningInConsole() ? new ArgvInput : null;
        $profile = $input?->getParameterOption('--env') ?: Env::get('APP_ENV');

        // A caller may already have selected a file using loadEnvironmentFrom().
        if ($this->environmentFile() === '.env' && in_array($profile, ['local', 'cloud'], true)
            && is_file($this->environmentPath().'/.env.'.$profile)) {
            $this->loadEnvironmentFrom('.env.'.$profile);
        }

        $file = $this->environmentFile();
        if (! in_array($file, ['.env.local', '.env.cloud'], true)) {
            return;
        }

        $role = substr($file, strlen('.env.'));
        $this->useStoragePath($this->basePath('storage/'.$role));

        // With cached configuration Laravel skips dotenv. Serve still needs to
        // pass the selected profile to its separate HTTP server process.
        if ($input?->getFirstArgument() === 'serve') {
            $_ENV['APP_ENV'] = $role;
        }
    }

    public function getCachedConfigPath()
    {
        return match ($this->environmentFile()) {
            '.env.local' => $this->bootstrapPath('cache/config-local.php'),
            '.env.cloud' => $this->bootstrapPath('cache/config-cloud.php'),
            default => parent::getCachedConfigPath(),
        };
    }
}
