---
name: flutter-architecture-and-ui-engineering
description: Architects clean, scalable Flutter applications with feature-first Clean Architecture, BLoC/Cubit state management, and native Arabic RTL support. Use when building Flutter screens, structuring features, managing state, or optimizing mobile UI performance.
---

# Flutter Architecture & UI Engineering

## Feature-First Clean Architecture
```text
lib/
  core/           # theme, routing, network, errors, l10n
  features/
    <feature>/
      data/       # models, datasources, repository impls
      domain/     # entities, repository contracts, usecases
      presentation/ # bloc/cubit, pages, widgets
```
- Keep business logic out of widgets; widgets render state and dispatch events/calls only.
- Depend on abstractions in `domain/`, inject implementations via `get_it` / DI container.

## BLoC / Cubit Best Practices
- Use **Cubit** for straightforward UI/local state; use **BLoC** for event-driven flows requiring transformers (debounce, droppable, restartable).
- Model states explicitly (`Initial`, `Loading`, `Success`, `Failure` or sealed classes) with immutable `Equatable`/`freezed` objects.
- Use `BlocBuilder` narrowly around affected subtrees; use `BlocListener` for one-shot side effects (snackbars, navigation).

## Arabic RTL & UI Engineering
- Wrap app with `locale: const Locale('ar')`, `supportedLocales`, and `GlobalMaterialLocalizations`/`GlobalWidgetsLocalizations`/`GlobalCupertinoLocalizations`.
- Always use directional APIs: `EdgeInsetsDirectional`, `AlignmentDirectional`, `BorderRadiusDirectional`, `TextAlign.start`.
- Use `ThemeData` tokens, `const` constructors, responsive `LayoutBuilder`/`MediaQuery`, and `ListView.builder` for large lists.
