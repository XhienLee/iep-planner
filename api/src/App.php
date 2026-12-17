<?php

declare(strict_types=1);

namespace IepPlanner;

use IepPlanner\Http\HttpError;
use IepPlanner\Http\Request;
use IepPlanner\Http\Response;
use IepPlanner\Http\Router;
use IepPlanner\Pdf\IepPdf;
use IepPlanner\Pdf\QuarterReportPdf;
use IepPlanner\Session\SessionStore;
use PDO;
use Throwable;

final class App
{
    private readonly Router $router;
    private readonly Auth $auth;
    private readonly LearnerStore $store;

    public function __construct(
        private readonly PDO $pdo,
        SessionStore $session,
        private readonly Config $config,
        ?callable $clock = null,
    ) {
        $this->auth = new Auth($pdo, $session, $clock);
        $this->store = new LearnerStore($pdo);
        $this->router = new Router();
        $this->routes();
    }

    public function handle(Request $request): Response
    {
        try {
            if (isset($request->body['__invalid_json'])) {
                throw new HttpError(400, 'The request body is not valid JSON.');
            }
            if ($request->isMutating()) {
                $this->auth->checkCsrf($request->header('x-csrf-token'));
            }

            return $this->router->dispatch($request);
        } catch (HttpError $e) {
            return Response::error($e->status, $e->getMessage(), $e->fields);
        } catch (Throwable $e) {
            error_log('[iep-planner] ' . $e::class . ': ' . $e->getMessage());

            return Response::error(500, 'Something went wrong on our side. Try again in a moment.');
        }
    }

    private function routes(): void
    {
        $r = $this->router;

        $r->add('GET', '/api/auth/me', fn () => Response::json([
            'teacher' => $this->auth->currentTeacher(),
            'csrf' => $this->auth->csrfToken(),
            'allowRegistration' => $this->config->allowRegistration,
            'demoLogin' => $this->config->demoLogin,
        ]));
        $r->add('POST', '/api/auth/register', function (Request $req) {
            if (!$this->config->allowRegistration) {
                throw new HttpError(403, 'New accounts are turned off on this site.');
            }
            $teacher = $this->auth->register($req->body);

            return Response::json(['teacher' => $teacher, 'csrf' => $this->auth->csrfToken()], 201);
        });
        $r->add('POST', '/api/auth/login', function (Request $req) {
            $teacher = $this->auth->login($req->body);

            return Response::json(['teacher' => $teacher, 'csrf' => $this->auth->csrfToken()]);
        });
        $r->add('POST', '/api/auth/demo', function () {
            if (!$this->config->demoLogin) {
                throw new HttpError(403, 'The demo account is turned off on this site.');
            }
            $teacher = $this->auth->loginAs($this->config->demoEmail);

            return Response::json(['teacher' => $teacher, 'csrf' => $this->auth->csrfToken()]);
        });
        $r->add('POST', '/api/auth/logout', function () {
            $this->auth->logout();

            return Response::noContent();
        });

        $r->add('GET', '/api/catalog', fn () => Response::json(Catalog::all()));

        $r->add('GET', '/api/learners', fn () => Response::json([
            'learners' => $this->store->listLearners($this->auth->requireTeacher()),
        ]));
        $r->add('POST', '/api/learners', function (Request $req) {
            $teacherId = $this->auth->requireTeacher();
            $id = $this->store->createLearner($teacherId, LearnerStore::validateLearner($req->body));

            return $this->learner($teacherId, $id, 201);
        });
        $r->add('GET', '/api/learners/{id}', fn (Request $req, array $p) => $this->learner($this->auth->requireTeacher(), $p['id']));
        $r->add('PUT', '/api/learners/{id}', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();
            $this->store->updateLearner($teacherId, $p['id'], LearnerStore::validateLearner($req->body), LearnerStore::editedAt($req->body));

            return $this->learner($teacherId, $p['id']);
        });
        $r->add('DELETE', '/api/learners/{id}', function (Request $req, array $p) {
            $this->store->deleteLearner($this->auth->requireTeacher(), $p['id']);

            return Response::noContent();
        });
        $r->add('PUT', '/api/learners/{id}/supports', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();
            $this->store->replaceSupports($teacherId, $p['id'], $req->input('supports'));

            return $this->learner($teacherId, $p['id']);
        });
        $r->add('PUT', '/api/learners/{id}/team', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();
            $this->store->replaceTeam($teacherId, $p['id'], $req->input('team'));

            return $this->learner($teacherId, $p['id']);
        });
        $r->add('GET', '/api/learners/{id}/pdf', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();
            $learner = $this->store->getLearner($teacherId, $p['id']);
            $teacher = (array) $this->auth->currentTeacher();
            $pdf = (new IepPdf())->render($learner, $teacher);
            $name = preg_replace('/[^A-Za-z0-9]+/', '-', $learner['last_name'] . '-' . $learner['first_name']);

            return new Response(200, $pdf, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="IEP-' . trim((string) $name, '-') . '.pdf"',
            ]);
        });

        $r->add('GET', '/api/learners/{id}/quarters', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();

            return Response::json(['quarters' => Quarters::forLearner($this->store->getLearner($teacherId, $p['id']))]);
        });
        $r->add('GET', '/api/learners/{id}/report', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();
            $learner = $this->store->getLearner($teacherId, $p['id']);
            $data = (new Validator($req->query))
                ->integer('quarter', 1, 4, 'Quarter')
                ->date('from', false, 'Start date')
                ->date('to', false, 'End date')
                ->text('remarks', 600, false, 'Remarks')
                ->validated();
            $defaults = Quarters::forLearner($learner)[$data['quarter'] - 1];
            $from = $data['from'] ?? $defaults['from'];
            $to = $data['to'] ?? $defaults['to'];
            if ($to < $from) {
                throw HttpError::invalid(['to' => 'The end date must be on or after the start date.']);
            }
            $teacher = (array) $this->auth->currentTeacher();
            $pdf = (new QuarterReportPdf())->render($learner, $teacher, $data['quarter'], $from, $to, $data['remarks']);
            $name = preg_replace('/[^A-Za-z0-9]+/', '-', $learner['last_name'] . '-' . $learner['first_name']);

            return new Response(200, $pdf, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="Quarter-' . $data['quarter'] . '-report-' . trim((string) $name, '-') . '.pdf"',
            ]);
        });

        $r->add('POST', '/api/learners/{id}/goals', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();
            $data = LearnerStore::validateGoal($req->body);
            $objectives = [];
            $raw = $req->input('objectives', []);
            if (is_array($raw)) {
                foreach (array_slice(array_values($raw), 0, LearnerStore::MAX_OBJECTIVES) as $item) {
                    if (is_array($item) && trim((string) ($item['description'] ?? '')) !== '') {
                        $objectives[] = LearnerStore::validateObjective($item);
                    }
                }
            }
            $this->store->createGoal($teacherId, $p['id'], $data, $objectives);

            return $this->learner($teacherId, $p['id'], 201);
        });
        $r->add('PUT', '/api/goals/{id}', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();

            return $this->learner($teacherId, $this->store->updateGoal($teacherId, $p['id'], LearnerStore::validateGoal($req->body)));
        });
        $r->add('DELETE', '/api/goals/{id}', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();

            return $this->learner($teacherId, $this->store->deleteGoal($teacherId, $p['id']));
        });
        $r->add('POST', '/api/goals/{id}/objectives', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();

            return $this->learner($teacherId, $this->store->createObjective($teacherId, $p['id'], LearnerStore::validateObjective($req->body)), 201);
        });
        $r->add('PUT', '/api/objectives/{id}', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();

            return $this->learner($teacherId, $this->store->updateObjective($teacherId, $p['id'], LearnerStore::validateObjective($req->body)));
        });
        $r->add('DELETE', '/api/objectives/{id}', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();

            return $this->learner($teacherId, $this->store->deleteObjective($teacherId, $p['id']));
        });

        $r->add('POST', '/api/goals/{id}/progress', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();

            return $this->learner($teacherId, $this->store->addProgress($teacherId, $p['id'], LearnerStore::validateProgress($req->body)), 201);
        });
        $r->add('DELETE', '/api/progress/{id}', function (Request $req, array $p) {
            $teacherId = $this->auth->requireTeacher();

            return $this->learner($teacherId, $this->store->deleteProgress($teacherId, $p['id']));
        });
    }

    private function learner(int $teacherId, int $learnerId, int $status = 200): Response
    {
        return Response::json(['learner' => $this->store->getLearner($teacherId, $learnerId)], $status);
    }
}
