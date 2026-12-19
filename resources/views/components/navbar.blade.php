<nav class="bg-gray-900 text-white">
    <div class="mx-auto flex w-full max-w-7xl flex-col gap-3 px-4 py-4 sm:px-6 md:flex-row md:items-center md:justify-between lg:px-8">
        <a href="{{ url('/') }}" class="text-lg font-bold whitespace-nowrap">Training Institute</a>

        <div class="flex flex-col gap-2 md:flex-row md:items-center md:gap-2">
            @guest
                <a href="{{ url('/register') }}" class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('register') ? 'bg-gray-800' : '' }}">Register</a>
                <a href="{{ route('login') }}" class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('login') ? 'bg-gray-800' : '' }}">Login</a>
            @endguest

            @auth
                <a href="{{ route('courses.index') }}" class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('courses.*') ? 'bg-gray-800' : '' }}">Courses</a>
                <a href="{{ route('students.index') }}" class="rounded-md px-3 py-2 text-sm font-medium hover:bg-gray-800 {{ request()->routeIs('students.*') ? 'bg-gray-800' : '' }}">Students</a>

                <form action="{{ route('logout') }}" method="POST" class="md:ml-2">
                    @csrf
                    <button type="submit" class="w-full cursor-pointer rounded-md border border-gray-600 px-3 py-2 text-sm font-medium hover:bg-gray-800 md:w-auto">Log Out</button>
                </form>
            @endauth
        </div>
    </div>
</nav>
