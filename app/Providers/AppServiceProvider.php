<?php

namespace App\Providers;

use App\AI\AgentManager;
use App\AI\AgentPipeline;
use App\AI\AgentResponseParser;
use App\AI\Agents\PlannerAgent;
use App\AI\Agents\ResearchAgent;
use App\AI\Tools\ToolDispatcher;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ToolDispatcher::class);
        $this->app->singleton(AgentResponseParser::class);

        $this->app->singleton(PlannerAgent::class, fn($app) => new PlannerAgent(
            dispatcher: $app->make(ToolDispatcher::class),
            parser:     $app->make(AgentResponseParser::class),
        ));

        $this->app->singleton(ResearchAgent::class, fn($app) => new ResearchAgent(
            dispatcher: $app->make(ToolDispatcher::class),
            parser:     $app->make(AgentResponseParser::class),
        ));

        $this->app->singleton(AgentPipeline::class, fn($app) => new AgentPipeline(
            planner:    $app->make(PlannerAgent::class),
            researcher: $app->make(ResearchAgent::class),
        ));

        // Реєструємо AgentManager під ключем 'agent' — для фасаду
        $this->app->singleton('agent', fn($app) => new AgentManager(
            planner:    $app->make(PlannerAgent::class),
            researcher: $app->make(ResearchAgent::class),
            pipeline:   $app->make(AgentPipeline::class),
        ));
    }

    public function boot(): void {}
}
