<?php

namespace App\Http\Controllers;

use App\Modules\MasterData\Application\CentralData;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

final class CentralDataController extends Controller
{
    public function __construct(private CentralData $data) {}

    public function index(Request $request, string $section)
    {
        return response()->view('admin.central-data', [
            ...$this->data->listing($request->user('staff'), $section),
            'sections' => array_filter(CentralData::SECTIONS, fn ($key) => $this->data->allowed($request->user('staff'), $key), ARRAY_FILTER_USE_KEY),
            'section' => $section, 'title' => CentralData::SECTIONS[$section][1],
        ])->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, string $section)
    {
        return $this->write($request, $section, null);
    }

    public function update(Request $request, string $section, string $id)
    {
        return $this->write($request, $section, $id);
    }

    private function write(Request $request, string $section, ?string $id)
    {
        $actor = $request->user('staff');
        abort_unless($this->data->allowed($actor, $section), 403);
        // التحقق من كلمة المرور لهذه الكتابة بعد فحص صلاحية الموظف.
        Validator::make(['current_password' => $request->request->all()['current_password'] ?? null],
            ['current_password' => 'required|string|max:255|current_password:staff'], [
                'current_password.*' => 'تحقق من كلمة المرور الحالية.',
            ])->validate();
        $name = match ($section) {
            'methods' => 'name', 'accounts' => 'account_name', 'references' => 'label',
        };
        $rules = [$name => 'required|string|max:'.($section === 'methods' ? 100 : 150)];
        if ($id !== null) {
            $rules['is_active'] = 'required|boolean';
        } else {
            $rules += match ($section) {
                'methods' => ['method_type' => 'required|in:CASH,WALLET',
                    'provider_code' => 'required_if:method_type,WALLET|prohibited_if:method_type,CASH|nullable|string|max:30'],
                'accounts' => ['payment_method_id' => 'required|uuid', 'account_number' => 'required|string|max:100'],
                'references' => ['category' => 'required|string|max:50', 'code' => 'required|string|max:50'],
            };
        }
        $input = $request->except(['_token', '_method', 'current_password']);
        if (array_diff_key($input, $rules)) {
            return back()->withErrors(['record' => 'لا يمكن تعديل هوية السجل.']);
        }
        $validator = Validator::make($input, $rules);
        if ($validator->fails()) {
            return back()->withErrors(['record' => 'راجع الحقول المطلوبة وأطوالها ونوع الوسيلة والمزوّد.']);
        }
        try {
            $this->data->save($actor, $section, $id, $validator->validated());
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        } catch (HttpExceptionInterface $e) {
            throw $e;
        } catch (Throwable $e) {
            Log::error('Central data write failed', ['exception_type' => $e::class]);

            return back()->withErrors(['record' => 'تعذر حفظ السجل.']);
        }

        return to_route('central.index', $section)->with('status', 'تم الحفظ.');
    }
}
