<x-layouts.app title="Create Course">
    <section class="mx-auto w-full max-w-2xl rounded-md border border-gray-200 bg-white p-4 shadow-sm sm:p-6 md:p-8">
        <h1 class="mb-6 text-2xl font-bold text-gray-900">Create Course</h1>
        <form action="{{ route('courses.store') }}" method="POST" class="space-y-5">
            @csrf
            <x-courses.form :course="new \App\Models\Course(['is_active' => true])" />
            <div class="flex flex-col gap-3 pt-2 sm:flex-row sm:items-center">
                <button type="submit" class="cursor-pointer rounded-md bg-blue-600 px-4 py-2 font-medium text-white hover:bg-blue-700">Create Course</button>
                <a href="{{ route('courses.index') }}" class="rounded-md border border-gray-300 bg-white px-4 py-2 text-center font-medium text-gray-700 hover:bg-gray-50">Cancel</a>
            </div>
        </form>
    </section>
</x-layouts.app>            