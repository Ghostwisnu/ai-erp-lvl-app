<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MenuController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['menus' => []]);
        }

        $roles = $user->roles->pluck('name')->toArray();
        $permissions = $user->getAllPermissions()->pluck('name')->toArray();
        $isSuperAdmin = in_array('super-admin', $roles);

        $menus = Menu::with('subMenus')->orderBy('order')->get();

        $filteredMenus = $menus->map(function ($menu) use ($permissions, $isSuperAdmin) {
            $menu->setRelation('subMenus', $menu->subMenus->filter(function ($sub) use ($permissions, $isSuperAdmin) {
                if ($isSuperAdmin) {
                    return true;
                }
                if (empty($sub->permission_name)) {
                    return true;
                }
                return in_array($sub->permission_name, $permissions);
            })->values());

            return $menu;
        })->filter(function ($menu) use ($permissions, $isSuperAdmin) {
            if (!$isSuperAdmin && !empty($menu->permission_name)) {
                if (!in_array($menu->permission_name, $permissions)) {
                    return false;
                }
            }

            if ($menu->subMenus->isEmpty() && empty($menu->route)) {
                return false;
            }

            return true;
        })->values();

        return response()->json([
            'menus' => $filteredMenus->map(function ($menu) {
                return [
                    'id' => $menu->id,
                    'name' => $menu->name,
                    'route' => $menu->route,
                    'icon' => $menu->icon,
                    'order' => $menu->order,
                    'permission_name' => $menu->permission_name,
                    'sub_menus' => $menu->subMenus->map(function ($sub) {
                        return [
                            'id' => $sub->id,
                            'menu_id' => $sub->menu_id,
                            'name' => $sub->name,
                            'route' => $sub->route,
                            'order' => $sub->order,
                            'permission_name' => $sub->permission_name,
                        ];
                    }),
                ];
            }),
        ]);
    }

    public function show(Request $request, Menu $menu): JsonResponse
    {
        $user = $request->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        $permissions = $user->getAllPermissions()->pluck('name')->toArray();
        $isSuperAdmin = $user->hasRole('super-admin');

        $menu->load('subMenus');

        $filteredSubMenus = $menu->subMenus->filter(function ($sub) use ($permissions, $isSuperAdmin) {
            if ($isSuperAdmin) {
                return true;
            }
            if (empty($sub->permission_name)) {
                return true;
            }
            return in_array($sub->permission_name, $permissions);
        })->values();

        if (!$isSuperAdmin && !empty($menu->permission_name) && !in_array($menu->permission_name, $permissions)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        return response()->json([
            'id' => $menu->id,
            'name' => $menu->name,
            'route' => $menu->route,
            'icon' => $menu->icon,
            'order' => $menu->order,
            'permission_name' => $menu->permission_name,
            'sub_menus' => $filteredSubMenus->map(function ($sub) {
                return [
                    'id' => $sub->id,
                    'menu_id' => $sub->menu_id,
                    'name' => $sub->name,
                    'route' => $sub->route,
                    'order' => $sub->order,
                    'permission_name' => $sub->permission_name,
                ];
            }),
        ]);
    }
}
