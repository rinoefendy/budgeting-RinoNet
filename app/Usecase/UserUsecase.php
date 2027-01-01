<?php

namespace App\Usecase;

use App\Constants\DatabaseConst;
use App\Constants\ResponseConst;
use App\Constants\UserConst;
use App\Http\Presenter\Response;
use App\Usecase\Budgeting\CentralAuthUsecase;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class UserUsecase extends Usecase
{
    public function __construct(
        protected CentralAuthUsecase $centralAuth
    ) {}

    public function getAll(array $filterData = []): array
    {
        try {
            $query = DB::table(DatabaseConst::USER())
                ->whereNull('deleted_at')
                ->whereIn('access_type', array_keys(UserConst::getAppAccessTypes()))
                ->when($filterData['keywords'] ?? false, function ($query, $keywords) {
                    return $query->where(function ($q) use ($keywords) {
                        $q->where('name', 'like', '%'.$keywords.'%')
                            ->orWhere('email', 'like', '%'.$keywords.'%');
                    });
                })
                ->when($filterData['access_type'] ?? false, function ($query, $accessType) {
                    if ($accessType !== 'all') {
                        return $query->where('access_type', $accessType);
                    }
                })
                ->orderBy('created_at', 'desc');

            $data = empty($filterData['no_pagination'])
                ? $query->paginate(20)
                : $query->get();

            if (! empty($filterData) && method_exists($data, 'appends')) {
                $data->appends($filterData);
            }

            return Response::buildSuccess(
                [
                    'list' => $data,
                ],
                ResponseConst::HTTP_SUCCESS
            );
        } catch (Exception $e) {
            Log::error(
                message: $e->getMessage(),
                context: [
                    'method' => __METHOD__,
                ]
            );

            return Response::buildErrorService($e->getMessage());
        }
    }

    public function getByID(int $id): array
    {
        try {
            $data = DB::table(DatabaseConst::USER())
                ->whereNull('deleted_at')
                ->where('id', $id)
                ->first();

            return Response::buildSuccess(
                data: collect($data)->toArray()
            );
        } catch (Exception $e) {
            Log::error(
                message: $e->getMessage(),
                context: [
                    'method' => __METHOD__,
                ]
            );

            return Response::buildErrorService($e->getMessage());
        }
    }

    public function create(Request $data): array
    {
        $validator = Validator::make($data->all(), [
            'name' => 'required',
            'email' => 'required|email|unique:users,email',
            'access_type' => 'required|in:'.implode(',', array_keys(UserConst::getAppAccessTypes())),
        ]);

        $validator->validate();

        DB::beginTransaction();
        try {
            $username = trim((string) $data['name']);
            $email = mb_strtolower(trim((string) $data['email']));
            $accessType = (int) $data['access_type'];
            $passwordHash = Hash::make(UserConst::DEFAULT_PASSWORD);
            $attachedExisting = false;

            if ($this->centralAuth->isEnabled()) {
                $synced = $this->centralAuth->writeThroughUpsert($username, $email, $accessType);
                $username = $synced['username'];
                $email = $synced['email'];
                $passwordHash = $synced['password_hash'];
                $attachedExisting = $synced['attached_existing'];
            }

            $existingLocal = DB::table(DatabaseConst::USER())
                ->whereRaw('LOWER(email) = ?', [$email])
                ->first();

            if ($existingLocal) {
                DB::table(DatabaseConst::USER())
                    ->where('id', $existingLocal->id)
                    ->update([
                        'name' => $username,
                        'email' => $email,
                        'access_type' => $accessType,
                        'password' => $passwordHash,
                        'is_active' => 1,
                        'deleted_at' => null,
                        'updated_by' => Auth::user()?->id,
                        'updated_at' => now(),
                    ]);
            } else {
                DB::table(DatabaseConst::USER())
                    ->insert([
                        'name' => $username,
                        'email' => $email,
                        'access_type' => $accessType,
                        'password' => $passwordHash,
                        'is_active' => 1,
                        'created_by' => Auth::user()?->id,
                        'created_at' => now(),
                    ]);
            }

            DB::commit();

            return Response::buildSuccessCreated(
                message: $attachedExisting
                    ? 'User sudah ada di Central Auth dan langsung ditautkan ke Budgeting RinoNet (password tetap sama).'
                    : ResponseConst::SUCCESS_MESSAGE_CREATED
            );
        } catch (Exception $e) {
            DB::rollback();

            Log::error(
                message: $e->getMessage(),
                context: [
                    'method' => __METHOD__,
                ]
            );

            return Response::buildErrorService($e->getMessage());
        }
    }

    public function update(Request $data, int $id): array|Exception
    {
        $validator = Validator::make($data->all(), [
            'name' => 'required|min:4',
            'email' => 'required|email|unique:users,email,'.$id,
            'access_type' => 'required|in:'.implode(',', array_keys(UserConst::getAppAccessTypes())),
        ]);

        $validator->validate();

        $update = [
            'name' => $data['name'],
            'email' => $data['email'],
            'access_type' => $data['access_type'],
            'updated_by' => Auth::user()?->id,
            'updated_at' => now(),
        ];

        DB::beginTransaction();

        try {
            DB::table(DatabaseConst::USER())
                ->where('id', $id)
                ->update($update);

            if ($this->centralAuth->isEnabled()) {
                $this->centralAuth->writeThroughUpsert(
                    (string) $data['name'],
                    (string) $data['email'],
                    (int) $data['access_type']
                );
            }

            DB::commit();

            return Response::buildSuccess(
                message: ResponseConst::SUCCESS_MESSAGE_UPDATED
            );
        } catch (Exception $e) {
            DB::rollback();

            Log::error(
                message: $e->getMessage(),
                context: [
                    'method' => __METHOD__,
                ]
            );

            return Response::buildErrorService($e->getMessage());
        }
    }

    public function delete(int $id): array
    {
        DB::beginTransaction();

        try {
            $target = DB::table(DatabaseConst::USER())->where('id', $id)->first();
            $delete = DB::table(DatabaseConst::USER())
                ->where('id', $id)
                ->update([
                    'deleted_by' => Auth::user()?->id,
                    'deleted_at' => now(),
                ]);

            if (! $delete) {
                DB::rollback();
                throw new Exception('FAILED DELETE DATA');
            }

            if ($target && $this->centralAuth->isEnabled()) {
                $this->centralAuth->revokeLocalAppAccess((string) $target->email, (string) $target->name);
            }

            DB::commit();

            return Response::buildSuccess(
                message: ResponseConst::SUCCESS_MESSAGE_DELETED
            );
        } catch (Exception $e) {
            DB::rollback();

            Log::error(
                message: $e->getMessage(),
                context: [
                    'method' => __METHOD__,
                ]
            );

            return Response::buildErrorService($e->getMessage());
        }
    }

    public function changePassword(array $data): array
    {
        $user = Auth::user();
        $userID = $user?->id;

        $centralUser = DB::connection('central_auth')
            ->table('users')
            ->whereNull('deleted_at')
            ->whereRaw('LOWER(email) = ?', [strtolower((string) ($user?->email ?? ''))])
            ->first();

        $validator = Validator::make($data, [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', 'min:6', 'different:current_password'],
        ]);

        $customAttributes = [
            'current_password' => 'Password Lama',
            'password' => 'Password Baru',
        ];
        $validator->setAttributeNames($customAttributes);
        $validator->after(function ($v) use ($data, $centralUser) {
            if (! $centralUser || ! Hash::check((string) ($data['current_password'] ?? ''), (string) $centralUser->password)) {
                $v->errors()->add('current_password', 'Password Lama tidak sesuai.');
            }
        });
        $validator->validate();

        $newHash = Hash::make($data['password']);
        DB::connection('central_auth')
            ->table('users')
            ->where('id', $centralUser->id)
            ->update([
                'password' => $newHash,
                'must_change_password' => false,
                'updated_at' => now(),
            ]);

        $shadowMarker = '!central_auth_only!:' . substr(hash('sha256', (string) $centralUser->id . ':' . $newHash), 0, 16);
        DB::table(DatabaseConst::USER())
            ->where('id', $userID)
            ->update([
                'password' => $shadowMarker,
                'updated_by' => $userID,
                'updated_at' => now(),
            ]);

        return Response::buildSuccess(
            message: ResponseConst::SUCCESS_MESSAGE_UPDATED
        );
    }

    public function resetPassword(int $id): array
    {
        $defaultPassword = UserConst::DEFAULT_PASSWORD;

        DB::beginTransaction();

        try {
            $newHash = Hash::make($defaultPassword);
            $targetUser = DB::table(DatabaseConst::USER())->where('id', $id)->first(['name', 'email']);

            DB::table(DatabaseConst::USER())
                ->where('id', $id)
                ->update([
                    'password' => $newHash,
                    'updated_by' => Auth::user()?->id,
                    'updated_at' => now(),
                ]);

            if ($targetUser && $this->centralAuth->isEnabled()) {
                $this->centralAuth->syncPasswordToCentral((string) $targetUser->email, (string) $targetUser->name, $newHash);
            }

            DB::commit();

            return Response::buildSuccess(
                message: 'Password berhasil direset ke '.UserConst::DEFAULT_PASSWORD
            );
        } catch (Exception $e) {
            DB::rollback();

            Log::error(
                message: $e->getMessage(),
                context: [
                    'method' => __METHOD__,
                ]
            );

            return Response::buildErrorService($e->getMessage());
        }
    }
}
