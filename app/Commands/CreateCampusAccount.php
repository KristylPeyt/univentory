<?php

namespace App\Commands;

use App\Models\AccountModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use DomainException;

final class CreateCampusAccount extends BaseCommand
{
    protected $group = 'UniVentory';
    protected $name = 'account:create';
    protected $description = 'Create a UniVentory student, faculty, or admin account.';
    protected $usage = 'account:create <role> <email> <full-name>';

    public function run(array $params)
    {
        if (count($params) !== 3) {
            CLI::error($this->usage);
            return EXIT_ERROR;
        }
        $password = getenv('UNIVENTORY_ACCOUNT_PASSWORD');
        if ($password === false) {
            CLI::error('Set UNIVENTORY_ACCOUNT_PASSWORD for this command.');
            return EXIT_ERROR;
        }
        try {
            (new AccountModel())->createAccount($params[2], $params[1], $password, $params[0]);
        } catch (DomainException $error) {
            CLI::error($error->getMessage());
            return EXIT_ERROR;
        }
        CLI::write('Account created.', 'green');
        return EXIT_SUCCESS;
    }
}
