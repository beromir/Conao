<?php

namespace App\Mcp\Servers;

use App\Mcp\Tools\ChangeTaskStateTool;
use App\Mcp\Tools\CreateTaskListGroupTool;
use App\Mcp\Tools\CreateTaskListTool;
use App\Mcp\Tools\CreateTaskTool;
use App\Mcp\Tools\DeleteTaskListGroupTool;
use App\Mcp\Tools\DeleteTaskListTool;
use App\Mcp\Tools\DeleteTaskTool;
use App\Mcp\Tools\GetTaskTool;
use App\Mcp\Tools\GetWorkspaceTool;
use App\Mcp\Tools\ListTaskListsTool;
use App\Mcp\Tools\ListTasksTool;
use App\Mcp\Tools\MergeTaskListsTool;
use App\Mcp\Tools\MoveTaskTool;
use App\Mcp\Tools\SetTaskListArchivedTool;
use App\Mcp\Tools\ToggleChecklistItemTool;
use App\Mcp\Tools\UpdateTaskListGroupTool;
use App\Mcp\Tools\UpdateTaskListTool;
use App\Mcp\Tools\UpdateTaskTool;
use Laravel\Mcp\Server;
use Laravel\Mcp\Server\Attributes\Instructions;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Attributes\Version;

#[Name('Conao')]
#[Version('1.0.0')]
#[Instructions('Interact with tasks, lists, and groups inside the authorized Conao workspace. Every read and write is strictly scoped to that single workspace. Call get_workspace or list_task_lists first to discover available list and group IDs.')]
class ConaoServer extends Server
{
    protected array $tools = [
        GetWorkspaceTool::class,
        ListTaskListsTool::class,
        ListTasksTool::class,
        GetTaskTool::class,
        CreateTaskTool::class,
        UpdateTaskTool::class,
        ChangeTaskStateTool::class,
        MoveTaskTool::class,
        ToggleChecklistItemTool::class,
        DeleteTaskTool::class,
        CreateTaskListTool::class,
        UpdateTaskListTool::class,
        SetTaskListArchivedTool::class,
        MergeTaskListsTool::class,
        DeleteTaskListTool::class,
        CreateTaskListGroupTool::class,
        UpdateTaskListGroupTool::class,
        DeleteTaskListGroupTool::class,
    ];
}
