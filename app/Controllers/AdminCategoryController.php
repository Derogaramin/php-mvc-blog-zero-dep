<?php

declare(strict_types=1);

/**
 * Controller مدیریت دسته‌ها — CRUD
 *
 * @package App\Controllers
 */

namespace App\Controllers;

use App\Core\Session;
use App\Core\Validator;
use App\Helpers\Helper;
use App\Models\Category;

final class AdminCategoryController extends Controller
{
    /**
     * GET /admin/categories — لیست دسته‌ها.
     *
     * @param array<string, mixed> $ctx
     */
    public function index(array $ctx): void
    {
        $categories = Category::allWithCounts();

        $this->view('admin/categories/index', [
            'title' => 'مدیریت دسته‌ها',
            'categories' => $categories,
        ], 'layouts/admin');
    }

    /**
     * POST /admin/categories/create — ایجاد دسته جدید.
     *
     * @param array<string, mixed> $ctx
     */
    public function store(array $ctx): void
    {
        $this->verifyCsrf();

        $name = $this->input('name', '');
        $slugInput = $this->input('slug', '');
        $description = $this->input('description', '');
        $parentId = $this->input('parent_id', '');

        $slug = $slugInput !== '' ? $slugInput : Helper::slug($name);
        $slug = Helper::slug($slug);

        $validator = new Validator([
            'name' => $name,
            'slug' => $slug,
        ]);
        $validator->required('name')->length('name', 2, 100);
        $validator->required('slug')->slug('slug')->length('slug', 2, 100);

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            $this->redirect('/admin/categories');
            return;
        }

        // بررسی تکراری نبودن slug
        if (Category::findBy('slug', $slug) !== null) {
            Session::flashType('error', 'این اسلاگ قبلاً استفاده شده است.');
            $this->redirect('/admin/categories');
            return;
        }

        $category = new Category([
            'name' => $name,
            'slug' => $slug,
            'description' => $description !== '' ? $description : null,
            'parent_id' => $parentId !== '' ? (int) $parentId : null,
        ]);
        $category->save();

        $this->app->logger()->info('Category created', ['category_id' => $category->id(), 'slug' => $slug]);

        Session::flashType('success', 'دسته با موفقیت ایجاد شد.');
        $this->redirect('/admin/categories');
    }

    /**
     * GET /admin/categories/{id}/edit — فرم ویرایش دسته.
     *
     * @param array<string, mixed> $ctx
     */
    public function edit(array $ctx): void
    {
        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->notFound('دسته یافت نشد.');
            return;
        }

        $category = Category::find($id);
        if ($category === null) {
            $this->notFound('دسته یافت نشد.');
            return;
        }

        $categories = Category::allWithCounts();

        $this->view('admin/categories/form', [
            'title' => 'ویرایش دسته: ' . $category->name(),
            'category' => $category->toArray(),
            'categories' => $categories,
        ], 'layouts/admin');
    }

    /**
     * POST /admin/categories/{id}/edit — ذخیره تغییرات.
     *
     * @param array<string, mixed> $ctx
     */
    public function update(array $ctx): void
    {
        $this->verifyCsrf();

        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->notFound('دسته یافت نشد.');
            return;
        }

        $category = Category::find($id);
        if ($category === null) {
            $this->notFound('دسته یافت نشد.');
            return;
        }

        $name = $this->input('name', '');
        $slugInput = $this->input('slug', '');
        $description = $this->input('description', '');
        $parentId = $this->input('parent_id', '');

        $slug = $slugInput !== '' ? $slugInput : Helper::slug($name);
        $slug = Helper::slug($slug);

        $validator = new Validator([
            'name' => $name,
            'slug' => $slug,
        ]);
        $validator->required('name')->length('name', 2, 100);
        $validator->required('slug')->slug('slug')->length('slug', 2, 100);

        if ($validator->fails()) {
            Session::flashType('error', 'لطفاً خطاهای فرم را اصلاح کنید.');
            $this->redirect('/admin/categories/' . $id . '/edit');
            return;
        }

        // بررسی تکراری نبودن slug (به جز خودش)
        $existing = Category::findBy('slug', $slug);
        if ($existing !== null && $existing->id() !== $category->id()) {
            Session::flashType('error', 'این اسلاگ قبلاً استفاده شده است.');
            $this->redirect('/admin/categories/' . $id . '/edit');
            return;
        }

        // جلوگیری از تنظیم parent_id برابر خودش
        if ($parentId !== '' && (int) $parentId === $category->id()) {
            Session::flashType('error', 'یک دسته نمی‌تواند والد خودش باشد.');
            $this->redirect('/admin/categories/' . $id . '/edit');
            return;
        }

        $category->fill([
            'name' => $name,
            'slug' => $slug,
            'description' => $description !== '' ? $description : null,
            'parent_id' => $parentId !== '' ? (int) $parentId : null,
        ]);
        $category->save();

        $this->app->logger()->info('Category updated', ['category_id' => $id]);

        Session::flashType('success', 'دسته با موفقیت به‌روزرسانی شد.');
        $this->redirect('/admin/categories');
    }

    /**
     * POST /admin/categories/{id}/delete — حذف دسته.
     *
     * @param array<string, mixed> $ctx
     */
    public function delete(array $ctx): void
    {
        $this->verifyCsrf();

        $id = (int) $this->param($ctx, 'id', '0');
        if ($id <= 0) {
            $this->json(['error' => 'invalid id'], 400);
            return;
        }

        $category = Category::find($id);
        if ($category === null) {
            $this->json(['error' => 'not found'], 404);
            return;
        }

        $name = $category->name();
        $category->delete();

        $this->app->logger()->info('Category deleted', ['category_id' => $id, 'name' => $name]);

        Session::flashType('success', "دسته «{$name}» حذف شد.");
        $this->redirect('/admin/categories');
    }
}
