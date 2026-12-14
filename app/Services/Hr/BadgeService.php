<?php

namespace App\Services\Hr;

use App\Models\Badge;
use App\Support\ApiPayload;
use App\Support\LegacyImage as Image;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

class BadgeService
{
    /**
     * Lists badge definitions for the module overview.
     *
     * @return Response
     */
    public function index()
    {
        if (auth()->user()->hasPermissionTo('badge_read')) {
            $badges = Badge::all();

            return compact('badges');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Returns an empty form payload for creating a badge definition.
     *
     * @return Response
     */
    public function create()
    {
        if (auth()->user()->hasPermissionTo('badge_create')) {
            return [];
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Creates a badge definition from the submitted data.
     *
     * @return Response
     */
    public function store(Request $request)
    {
        if (auth()->user()->hasPermissionTo('badge_create')) {
            if (! empty($request->hasFile('image'))) {
                $filename = $request->name.'-'.rand('1', '9999');
                $imageUrl = $this->storeMedia($request->file('image'), $filename);
                if ($imageUrl) {
                    $badge = new Badge;
                    $badge->name = $request->name;
                    $badge->image = $imageUrl;
                    $badge->description = $request->description;
                    $badge->rules = $request->rules;
                    $badge->validity = $request->validity;
                    if ($badge->save()) {
                        return ApiPayload::result('message', 'Badge added successfully.');
                    } else {
                        return ApiPayload::result('error', 'An error occurred. Please try again.');
                    }
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Loads the badge definition for editing.
     *
     * @param  Badge  $badge
     * @return Response
     */
    public function edit($id)
    {
        if (auth()->user()->hasPermissionTo('badge_update')) {
            $badge = Badge::where('id', $id)->first();

            return compact('badge');
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Saves changes to the selected badge definition.
     *
     * @param  Badge  $badge
     * @return Response
     */
    public function update(Request $request, $id)
    {
        if (auth()->user()->hasPermissionTo('badge_update')) {
            $badge = Badge::where('id', $id)->first();
            $badgeImage = $badge->image;
            if (! empty($request->hasFile('image'))) {
                $filename = $request->name.'-'.rand('1', '9999');
                $imageUrl = $this->storeMedia($request->file('image'), $filename);
                if ($imageUrl) {
                    $badge->image = $imageUrl;
                } else {
                    return ApiPayload::result('error', 'An error occurred. Please try again.');
                }
            }
            $badge->name = $request->name;
            $badge->description = $request->description;
            $badge->rules = $request->rules;
            $badge->validity = $request->validity;
            if ($badge->save()) {
                if (! empty($request->hasFile('image'))) {
                    Storage::delete('/public/images/badge/'.$badgeImage);
                }

                return ApiPayload::result('message', 'Badge updated successfully.');
            } else {
                return ApiPayload::result('error', 'An error occurred. Please try again.');
            }
        } else {
            return ApiPayload::result('error', 'Unauthorised Access');
        }
    }

    /**
     * Stores the image used by a badge definition.
     */
    public function storeMedia($file, $filename)
    {
        if (! empty($file)) {
            $savelocation = 'storage/images/badge/';
            if (! file_exists($savelocation)) {
                mkdir($savelocation, 0755, true);
            }
            $imagename = $filename.'.'.$file->getClientOriginalExtension();
            Image::make($file->getRealPath())->save($savelocation.$imagename);

            return $imagename;
        }
    }

    /**
     * Changes the status of the selected badge definition.
     */
    public function toggleStatus(Request $request)
    {
        if (auth()->user()->hasPermissionTo('badge_update')) {
            $cms = Badge::find($request->id)->update(['status' => $request->status]);

            return response()->json(['success' => 'Status changed successfully.']);
        } else {
            return response()->json(['error' => 'Unauthorised Access']);
        }
    }
}
