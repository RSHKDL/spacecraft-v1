# DDD & CQRS principles — reference for `ddd-audit`

The auditor judges the code against this file only.

## Rules for the auditor

- **Cite principle IDs** (`AGG-3`). A finding that matches no principle here is
  reported as *unsourced opinion*, never as a violation.
- **Never quote a book from memory**, never add a page or chapter number that is
  not written here.
- **Two kinds of exceptions, two places.**
  - *Accepted exceptions* (in a principle below) are the ones **the source
    itself** allows. A deviation matching one is not an anti-pattern.
  - *Project decisions* live in `.claude/DECISIONS.md`: why this project
    departs from a principle, and when to reconsider (its trigger).
  - A deviation that matches an accepted exception but has no decision is an
    undocumented deviation (worth recording), not an anti-pattern.
- **Detection hints are leads, not proof.** Read the code before concluding.
- **Source status**, per citation:
  - no marker: checked by a human against the source;
  - `(checked against text)`: checked against the source text by an agent,
    with a quote on record, not yet by a human;
  - `(unverified)`: not checked at all.

  Report the status as is; never present an unverified citation as certain.
- Statements marked *(this file's own)* go beyond the cited sources: they are
  project conventions, weaker than a sourced rule.

## Sources

| Key | Work | Access |
|---|---|---|
| E | Eric Evans, *Domain-Driven Design: Tackling Complexity in the Heart of Software*, Addison-Wesley, 2003 | book |
| ER | Eric Evans, *Domain-Driven Design Reference: Definitions and Pattern Summaries*, 2015, CC-BY | free PDF, domainlanguage.com |
| V | Vaughn Vernon, *Implementing Domain-Driven Design*, Addison-Wesley, 2013 | book |
| VD | Vaughn Vernon, *Domain-Driven Design Distilled*, Addison-Wesley, 2016 | book |
| EAD | Vaughn Vernon, *Effective Aggregate Design*, parts I–III, 2011 | free PDFs, dddcommunity.org |
| F | Martin Fowler, bliki, `martinfowler.com/bliki/<Name>.html` | free |
| M | Bertrand Meyer, *Object-Oriented Software Construction*, 2nd ed., 1997 | book |
| GY | Greg Young, *CQRS Documents*, 2010 | free PDF |
| UD | Udi Dahan, *Clarified CQRS*, 2009 | free, udidahan.com |
| MS | Microsoft, *.NET Microservices: Architecture for Containerized .NET Applications*, chapter "Tackle business complexity in a microservice with DDD and CQRS patterns" | free, learn.microsoft.com |
| C | Alistair Cockburn, *Hexagonal Architecture*, 2005 | free, alistair.cockburn.us |
| N | Matthias Noback, *Advanced Web Application Architecture*, 2020 | book |
| DIP | Carlos Buenosvinos, Christian Soronellas, Keyvan Akbary, *Domain-Driven Design in PHP*, 2017 | book; free gitbook |

---

## UL — Ubiquitous Language

### UL-1 — Code names come from the ubiquitous language
- **Statement**: names in the code (classes, methods, commands, queries,
  events) are the team's terms for this bounded context. A concept that is not
  part of the language has no place in the model.
- **Source**: V ch. 1, "Ubiquitous Language" (checked against text); V ch. 2 (checked against text); E ch. 2 (unverified); F `UbiquitousLanguage` (unverified).
- **Symptom**: a domain concept named differently in code and in the team's
  language; a model class standing for no concept of the language. Technical
  names for domain concepts (`Manager`, `Data`, `Info`) *(this file's own)*.
- **Detection**: compare names in `src/Domain/`, `src/Application/*/Command/`
  and `*/Query/` with the language. `docs/GLOSSARY.md` is a proxy for it, not
  the authority (see UL-3).

### UL-2 — Behaviour is named after intent, not mechanism
- **Statement**: aggregate methods, commands and application service methods
  express a business intent (`christen`, `retrofit`, `disband`), not a data
  operation (`update`, `set`, `edit`, `save`). Guarding a setter does not fix
  it: the setter then has to understand the whole context of the change.
- **Source**: V ch. 1, "Anemia and Memory Loss" (checked against text); E ch. 10, "Intention-Revealing Interfaces" (unverified); GY, task-based UI (unverified).
- **Symptom**: `UpdateShip`, `setName()`, `EditFleet`, `saveCustomer()`.
- **Detection**: grep `function set`, `Update`, `Edit` in `src/Domain/` and
  `src/Application/`.

### UL-3 — The code is the authority on the language
- **Statement**: a change of the model is a change of the language, and the
  reverse. The code and the team's speech are the only guaranteed current
  expression of the language; documentation such as a glossary supports it
  and may lag behind.
- **Source**: V ch. 1, "Ubiquitous Language" (checked against text); E ch. 2 (unverified).
- **Symptom**: a domain term used in code that nobody could explain in the
  language; a glossary entry describing behaviour the code no longer has.
- **Detection**: diff new domain names against `docs/GLOSSARY.md`. A gap is a
  reminder to update the glossary (informational), never a violation of the
  code.

---

## BC — Bounded Contexts & Modules

### BC-1 — Each model has an explicit, linguistic boundary
- **Statement**: a model is valid inside a bounded context, which is
  principally a linguistic boundary; the same word may mean different things
  in two contexts, never inside one. Bounded contexts are not a substitute for
  modules: a folder `src/Domain/<X>/` is a module, not a context, unless the
  language diverges there.
- **Source**: V ch. 2, "Bounded Context Is Explicit and Linguistic" (checked against text); V ch. 9 (checked against text); E ch. 14 (unverified); F `BoundedContext` (unverified).
- **Symptom**: one class serving two meanings; a term with several meanings
  inside one context.
- **Detection**: classes of one `src/Domain/<X>/` used by another with
  divergent expectations.

### BC-2 — Modules are cohesive and named in the language
- **Statement**: modules group highly cohesive concepts, carry domain names,
  and aim for low coupling and acyclic dependencies between them.
- **Accepted exceptions**: a dependency cycle between parent and child modules
  of the same family (e.g. a root acting as factory for its siblings), traded
  for organizational clarity. Layer modules (`Application`, `Infrastructure`)
  and a `domain.model`-like root are not technical-naming violations.
- **Source**: V ch. 9, "Designing with Modules" (checked against text); E ch. 5, "Modules" (unverified).
- **Symptom**: modules named after technical kinds of objects (`Entity/`,
  `Model/`, `Utils/`); cycles between unrelated modules.
- **Detection**: grep `use App\\Domain\\` per module, look for cycles.

### BC-3 — Crossing a boundary is an explicit translation of minimal state
- **Statement**: a context never relies on another context's internals. What
  crosses the boundary is translated into the local model, and only the
  minimal state the local model needs is kept: identities rather than copies
  of foreign objects.
- **Accepted exceptions**: other integration relationships (Conformist, Shared
  Kernel, Open Host Service / Published Language) are legitimate choices; the
  source advises avoiding Shared Kernel and Conformist when possible.
- **Source**: V ch. 3, "Anticorruption Layer" (checked against text); V ch. 13 (checked against text); E ch. 14, "Context Map", "Anticorruption Layer" (unverified).
- **Symptom**: one context reading another's internal state or keeping live
  references into it; large copies of foreign data.
- **Detection**: cross-module calls beyond a public, intentional contract;
  copied foreign fields beyond ids.

---

## LAY — Isolating the Domain

### LAY-1 — Core domain objects depend on nothing outside the domain
- **Statement**: core domain objects (entities, value objects, domain services)
  depend neither on the application layer nor on infrastructure. Framework
  services (HTTP, forms, bus, templating) are included in "infrastructure"
  *(this file's own)*.
- **Accepted exceptions**: technical implementations of domain interfaces may
  live in a dedicated implementation module of the domain layer.
- **Source**: V ch. 4, "Layers" (checked against text); E ch. 4, "Layered Architecture" (unverified); C (unverified).
- **Symptom**: `use App\Application\…`, `use App\Infrastructure\…`,
  `Symfony\Component\HttpFoundation`, `Form`, `Messenger`, `Twig` in a core
  domain object.
- **Detection**: grep `^use ` in `src/Domain/`.

### LAY-2 — The application layer does not depend on infrastructure
- **Statement**: the application layer depends on domain interfaces;
  infrastructure implements them (dependency inversion). Traditional relaxed
  layers allow the coupling; the source prefers inversion.
- **Source**: V ch. 4, "Dependency Inversion Principle" (checked against text); V ch. 14, "Infrastructure" (checked against text); C (unverified).
- **Symptom**: a handler or finder interface importing a Doctrine repository or
  an HTTP class.
- **Detection**: grep `App\\Infrastructure` and `Doctrine\\` in `src/Application/`.

### LAY-3 — Persistence and presentation concerns stay out of the model
- **Statement**: storage is not a responsibility of the model (repository
  implementations live in infrastructure), and persistence details must not
  leak through the model's public interface. View-specific derivations are
  made outside the model. ORM mapping, validation framework constraints, CSS
  classes, translation keys and HTTP status codes in the model *(this file's
  own extension)*.
- **Source**: V ch. 4, "Layers" (checked against text); V ch. 5, persistence leakage of surrogate identity (checked against text); V ch. 14, "Presentation Model" (checked against text); C (unverified).
- **Symptom**: `Doctrine\ORM\Mapping` attributes, `Symfony\Component\Validator`
  constraints, Bootstrap class names in `src/Domain/`; public accessors
  existing only for the ORM.
- **Detection**: grep `Doctrine\\ORM\\Mapping`, `Assert\\`, `text-`, `bg-`,
  `badge` in `src/Domain/`.

### LAY-4 — Business rules live in the domain
- **Statement**: the user interface and application services hold no business
  logic; they delegate to the model.
- **Accepted exceptions**: UI validation of a different kind than the
  domain's (format, presence); view-derived logic in a presentation model,
  based on the state of the model.
- **Source**: V ch. 4, "Layers" (checked against text); V ch. 14, "Presentation Model" (checked against text); E ch. 4, "Smart UI" (unverified).
- **Symptom**: a condition on business state in a controller or a Twig
  template; a repository query encoding a rule that the model ignores *(this
  file's own)*.
- **Detection**: read controllers in `src/Infrastructure/Http/`, templates, and
  `WHERE` clauses in `src/Infrastructure/*/Doctrine*`.

---

## ENT — Entities

### ENT-1 — Identity, not attributes, defines an entity
- **Statement**: an entity stays the same object across state changes. Its
  identity is protected from modification once assigned. Equality is based on
  identity.
- **Accepted exceptions**: attribute-based equality when identity is assigned
  late (it must then behave like a value object); identity composed of several
  attributes (e.g. tenant + username); a modify-once, guarded, internal
  identity setter.
- **Source**: V ch. 5, "Why We Use Entities", "Identity Stability", "When the Timing of Identity Generation Matters" (checked against text); E ch. 5, "Entities" (unverified).
- **Symptom**: an identity that can change after assignment; equality on
  attributes while identity is available.
- **Detection**: id properties and their writers; `equals()` on entities.

### ENT-2 — Identity is a dedicated type, assigned early when it matters
- **Statement**: an entity's identity is a value object, not a raw scalar.
  It is assigned before persistence when events or equality need it; a
  correctly designed constructor then takes it as a parameter.
- **Accepted exceptions**: late, database-generated identity when neither
  events nor identity-based equality need it before persistence.
- **Source**: V ch. 5, "Unique Identity", "When the Timing of Identity Generation Matters" (checked against text).
- **Symptom**: `int`/`string` ids passed around the domain; an event or a set
  needing an id that does not exist yet.
- **Detection**: domain signatures with `string $…Id` / `int $…Id`.

### ENT-3 — State changes go through guarded behaviour named in the language
- **Statement**: an entity's state changes through methods named in the
  language that enforce its invariants. Several setters needed for one request
  is a smell: the intent becomes ambiguous and no single meaningful event can
  come out of it.
- **Accepted exceptions**: private self-encapsulating setters with guards; a
  public setter when the language calls for it and it guards.
- **Source**: V ch. 5, "Digging for Essential Behavior", "Construction" (checked against text); E ch. 5 (unverified).
- **Symptom**: public writable properties; public setters with no meaning in
  the language; a handler calling several setters in a row.
- **Detection**: grep `public (?!readonly|function|const)` and `function set`
  in `src/Domain/`; sequences of mutator calls in handlers.

### ENT-4 — Constructors establish the invariants
- **Statement**: state required by an invariant is provided through
  constructor parameters; a complex instantiation goes through a factory.
- **Source**: V ch. 5, "Construction" (checked against text).
- **Symptom**: an entity built empty, then completed by calls before it is
  valid.
- **Detection**: constructors with fewer parameters than the invariants need.

---

## VO — Value Objects

### VO-1 — Value objects are immutable
- **Statement**: once built, a value object never changes; none of its
  methods changes its state, and an operation returns a new instance. A
  concept that must change over time is an entity, not a value.
- **Source**: V ch. 6, "Immutable" (checked against text); E ch. 5, "Value Objects" (unverified); F `ValueObject` (unverified).
- **Symptom**: non-readonly property; method assigning `$this->…` outside the
  constructor.
- **Detection**: VO classes without `readonly`; `void` methods on VOs.

### VO-2 — Value objects compare by type and value
- **Statement**: two value objects of the same type with equal attributes are
  equal. The equality semantics of collection VOs (order, duplicates) are
  explicit *(this file's own)*.
- **Source**: V ch. 6, "Value Equality" (checked against text); E ch. 5 (unverified); F `ValueObject` (unverified).
- **Symptom**: identity comparison (`===` on objects) where value equality is
  meant; collection equality depending on accidental order.
- **Detection**: `===` between VOs; `equals()` implementations.

### VO-3 — Value objects are whole and valid by construction
- **Statement**: a value object is created whole, in one operation: its
  attributes are never populated after construction, and guards reject
  invalid input at that moment. Without guarded parts, an entity cannot be
  protected from invalid state.
- **Source**: V ch. 5, "Validating Attributes/Properties" (checked against text); V ch. 6, "Conceptual Whole" (checked against text); DIP ch. 3 (unverified).
- **Symptom**: `isValid()` methods; setters on a VO; validation of a concept
  spread outside its VO.
- **Detection**: grep `isValid`, `function set` in VO classes; constructors
  without guards.

### VO-4 — Concepts with rules are typed, not primitives
- **Statement**: a concept with its own rules or behaviour, or tied to other
  attributes (amount and currency), is a value object, not a bare scalar.
- **Accepted exceptions**: a self-contained scalar with no behaviour and no
  relation to other attributes (a flag, a plain count) may stay a primitive.
  Wrapping one anyway is a harmless excess, not a finding.
- **Source**: V ch. 6, "Conceptual Whole", "Is Everything a Value Object?" (checked against text); DIP ch. 3 (unverified).
- **Symptom**: logic about a concept leaking out of the model because it is a
  plain string or int; related primitives always passed together.
- **Detection**: scalar parameters in public methods of `src/Domain/`, then
  check whether rules apply to them.

### VO-5 — Operations are side-effect free
- **Statement**: value object methods return results without modifying
  anything. They take values, not entities, as parameters, and never cause an
  entity's modification. Returning the same type is preferred when it makes
  sense, not required.
- **Source**: V ch. 6, "Side-Effect-Free Behavior" (checked against text); E ch. 10, "Side-Effect-Free Functions", "Closure of Operations" (unverified).
- **Symptom**: a VO method that writes elsewhere, returns `void`, or takes an
  entity and changes it.
- **Detection**: VO methods with `void` return type or entity parameters.

### VO-6 — Prefer values over entities
- **Statement**: model a concept as a value object wherever it does not need
  a unique identity; an entity holds values rather than child entities when
  possible.
- **Source**: V ch. 6 (introduction, "Challenge Your Assumptions") (checked against text).
- **Symptom**: a child entity with an id nobody uses.
- **Detection**: entities inside aggregates; who reads their id.

---

## AGG — Aggregates

### AGG-1 — Model true invariants in consistency boundaries
- **Statement**: an aggregate's boundary is defined by the invariants (stated
  or implicit) that must hold at the end of every transaction, not by
  navigation convenience or object composition.
- **Source**: V ch. 10, "Rule: Model True Invariants in Consistency Boundaries" (checked against text); EAD part I (unverified).
- **Symptom**: objects inside an aggregate with no invariant tying them to the
  root; a rule spanning two aggregates neither inside one boundary nor handled
  by eventual consistency.
- **Detection**: for each root, list its invariants and check each internal
  object takes part in one.

### AGG-2 — Design small aggregates
- **Statement**: limit an aggregate to its root and the minimal number of
  attributes and value-typed properties its true invariants need; large
  clusters cause contention and load costs.
- **Source**: V ch. 10, "Rule: Design Small Aggregates" (checked against text); EAD part I (unverified); VD ch. 4 (unverified).
- **Symptom**: unbounded collections loaded with the root.
- **Detection**: collection properties on roots; their expected size.

### AGG-3 — Reference other aggregates by identity
- **Statement**: prefer referencing another aggregate by its identity rather
  than holding the object.
- **Accepted exceptions**: a direct (typically lazy-loaded) reference to ease
  measured query performance issues, weighed against size and performance.
- **Source**: V ch. 10, "Rule: Reference Other Aggregates by Identity", "Reasons to Break the Rules" (checked against text); EAD part II (unverified).
- **Symptom**: a property typed with another aggregate root; an ORM association
  between two roots (a lead: check for a recorded performance reason).
- **Detection**: root class names in other roots' properties; `ManyToOne`,
  `OneToMany` etc. between roots.

### AGG-4 — One transaction modifies one aggregate, by default
- **Statement**: a transaction modifies a single aggregate instance; consistency
  across aggregates is eventual (events, batch processing). Tie-breaker: if it
  is the acting user's job to make the data consistent, prefer transactional
  consistency; if it is another user's or the system's job, eventual.
- **Accepted exceptions**: creating several whole aggregates at once for UI
  convenience; no technical mechanism for eventual consistency; an imposed
  global transaction (still avoid modifying several aggregates locally).
- **Source**: V ch. 10, "Rule: Model True Invariants in Consistency Boundaries", "Rule: Use Eventual Consistency Outside the Boundary", "Reasons to Break the Rules" (checked against text); EAD part II (unverified).
- **Symptom**: a handler mutating two existing roots and saving both, with no
  recorded reason.
- **Detection**: handlers calling behaviour on two roots, or two repositories'
  `save()`.

### AGG-5 — Internals are modified only through the root
- **Statement**: outside code never modifies an aggregate's internal objects;
  state changes go through root methods (Tell, Don't Ask). The root may expose
  read-only access to parts; forbidding all navigation beyond the root (Law of
  Demeter) is the stricter option.
- **Source**: V ch. 10, "Using Law of Demeter and Tell, Don't Ask" (checked against text); E ch. 6, "Aggregates" (unverified).
- **Symptom**: a getter returning internal objects that outside code can
  mutate; external code changing a child.
- **Detection**: getters returning `Collection`/arrays of internal entities,
  and whether those expose mutators.

### AGG-6 — Another aggregate may be passed in; only the receiver is modified
- **Statement**: another aggregate, looked up beforehand by the application
  layer, may be passed to a command method; only the receiving aggregate is
  modified. The receiver keeps only the other's identity (see AGG-3).
  Injecting a repository into an aggregate to look others up should generally
  be viewed as harmful.
- **Accepted exceptions**: for complex, domain-specific lookups, a domain
  service passed to the command method (double dispatch).
- **Source**: V ch. 10, "Model Navigation"; V ch. 10, "Avoid Dependency Injection" (checked against text).
- **Symptom**: the received aggregate mutated by the receiver; a repository
  called from inside an aggregate; the received aggregate stored in a property
  (AGG-3).
- **Detection**: root methods typed with another root, and what they call on
  it; repository types in `src/Domain/` entity signatures or properties.

---

## RICH — Rich Model & Domain Services

### RICH-1 — No anemic domain model
- **Statement**: domain objects carry the behaviour that belongs to them. A
  model whose objects only hold accessors, with the logic in services or
  application services, costs most of a domain model and gives little of its
  benefit. Accessors are not the problem; being the only behaviour is.
- **Accepted exceptions**: a deliberately simple context may choose
  Transaction Script or Active Record instead of a domain model.
- **Source**: V ch. 1, "Anemia and Memory Loss" (checked against text); V ch. 5 (checked against text); V ch. 7, "Make Sure You Need a Service" (checked against text); F `AnemicDomainModel` (unverified).
- **Symptom**: entities with only accessors; handlers computing business
  outcomes.
- **Detection**: ratio of accessors to business methods per entity; logic in
  `src/Application/`.

### RICH-2 — Tell, don't ask
- **Statement**: ask an object to do something rather than reading its state
  to decide on its behalf.
- **Source**: V ch. 10, "Using Law of Demeter and Tell, Don't Ask" (checked against text); F `TellDontAsk` (unverified).
- **Symptom**: `if ($x->getA() …) { $x->doB(); }` outside `$x`.
- **Detection**: getter calls followed by decisions in handlers or services.

### RICH-3 — Domain services for what no single object should do
- **Statement**: a domain service is a stateless operation named in the
  language, used when a significant business process, a transformation, or a
  calculation needing several domain objects is not the natural
  responsibility of one entity or value object. A domain service may use
  repositories; an aggregate should not. It is not an application service:
  business logic goes in the domain service, transactions and security in the
  application service. Overusing services leads to an anemic model.
- **Source**: V ch. 7, "What a Domain Service Is", "Make Sure You Need a Service" (checked against text); E ch. 5, "Services" (unverified).
- **Symptom**: a service holding the logic of a single aggregate; business
  rules in an application service. `*Manager`, `*Helper` *(this file's own)*.
- **Detection**: services in `src/Domain/` and who they act on.

### RICH-4 — Implicit rules are made explicit
- **Statement**: a business rule repeated or buried in conditions becomes a
  named concept (specification, policy, value object).
- **Source**: E ch. 9, "Specification" (unverified).
- **Symptom**: the same compound condition in several places.
- **Detection**: duplicated conditions across domain, queries and templates.

---

## REPO — Factories & Repositories

### REPO-1 — Repositories are for aggregate roots
- **Statement**: only aggregates have repositories; internals are loaded and
  saved with their root.
- **Accepted exceptions**: types sharing a hierarchy may share a repository; a
  finder returning inner parts, for performance, used with caution.
- **Source**: V ch. 12 (introduction) (checked against text); E ch. 6, "Repositories" (unverified).
- **Symptom**: a repository for a child entity or a value object.
- **Detection**: `*Repository` classes vs aggregate roots.

### REPO-2 — The contract lives with the aggregate
- **Statement**: the repository interface lives in the aggregate's module;
  collection-oriented by default. Many finders built for specific screens are
  a smell: the repository masks an aggregate mis-design or, if boundaries are
  sound, the need for a read side (CQRS).
- **Accepted exceptions**: a persistence-oriented, save-based contract; a few
  use-case-optimal finders returning value objects.
- **Source**: V ch. 12, "Persistence-Oriented Repositories", "Additional Behavior" (checked against text); DIP ch. 10 (unverified).
- **Symptom**: interface missing or in infrastructure; many repository
  methods built for listing screens.
- **Detection**: `src/Domain/*/*Repository.php` vs methods used by queries.

### REPO-3 — Reconstitution is not creation
- **Statement**: restoring an object from storage does not re-run
  creation-only rules, generate a new identity, or announce a creation.
- **Source**: E ch. 6, "Factories", reconstitution (unverified).
- **Symptom**: the storage path calling the creation factory.
- **Detection**: Doctrine types / hydration code and which constructors they
  call.

### REPO-4 — Creation that must guarantee state is encapsulated
- **Statement**: a factory (a factory method on a related root, a domain
  service, or a named constructor) creates the aggregate whole when creation
  must guarantee correct state or associations, or express the language.
- **Accepted exceptions**: a plain constructor for non-complex creation.
- **Source**: V ch. 11, "Factories in the Domain Model", "Factory Method on Aggregate Root" (checked against text); E ch. 6, "Factories" (unverified).
- **Symptom**: `new` followed by several setup calls in a handler; the caller
  responsible for setting associations right.
- **Detection**: aggregate instantiation sites in `src/Application/`.

### REPO-5 — Aggregates do not manage their own persistence
- **Statement**: persistence goes through repositories only; an aggregate does
  not save or delete itself or its parts.
- **Source**: V ch. 12 (checked against text).
- **Symptom**: `save()`/`delete()` on an entity; an entity holding an entity
  manager.
- **Detection**: persistence calls inside `src/Domain/`.

---

## APP — Application Layer

### APP-1 — Application services are thin
- **Statement**: an application service coordinates a use case on the model:
  load, delegate to the domain, save. When it grows beyond that, domain logic
  is leaking into it and the model is becoming anemic.
- **Source**: V ch. 4, "Layers" (checked against text); V ch. 14, "Application Services" (checked against text); E ch. 4 (unverified).
- **Symptom**: business branching in a handler.
- **Detection**: conditions in `src/Application/*/Command/*Handler.php`.

### APP-2 — Commands and queries are plain messages
- **Statement**: a command or a query carries basic types and ids, no domain
  objects, and is named for the operation. Immutable and without behavior
  *(not from V: its sample command has public setters)*.
- **Accepted exceptions**: a command may carry value objects built by the
  input adapter (DTO `toCommand()`, API controller, message consumer), so
  that no command can exist with invalid data and each adapter reports the
  failure in its own format. It stays a deliberate trade-off only while the
  command is **never exposed** outside the process: an external producer goes
  through an adapter with its own schema, which translates into the command.
  Reopen it with the first durable asynchronous transport for commands: the
  serialized messages then embed class names, so renaming a VO (ids included)
  breaks pending messages.
- **Source**: V ch. 14, "Sample Application Service" (checked against text), for basic types and naming; GY (unverified); N (unverified).
- **Symptom**: a command carrying an entity or a service; logic in a message;
  a command dispatched straight from outside the process (external producer,
  public endpoint deserializing into it).
- **Detection**: properties and methods of `src/Application/*/Command/*.php`
  and `*/Query/*.php`.

### APP-3 — The boundary validates form, the domain validates knowledge
- **Statement**: validation at the boundary (UI, form) is of a different kind
  than the domain's, which keeps the coarse-grained rules expressing business
  knowledge. The boundary delegates business rules to the domain rather than
  re-implementing them *(this file's own)*.
- **Source**: V ch. 4, "Layers" (checked against text); N (unverified).
- **Symptom**: a business rule implemented only in a form or validator.
- **Detection**: custom constraints and form logic in `src/Infrastructure/Http/`.

### APP-4 — The application layer owns transactions, security and use cases
- **Statement**: one application service method (handler) per use case flow;
  it controls the transaction and security. Command handlers are independent:
  none uses another.
- **Source**: V ch. 14, "Application Services" (checked against text); V ch. 4, CQRS "Command Processors" (checked against text).
- **Symptom**: a handler calling another handler or dispatching a command
  synchronously; transaction or authorization logic in the domain.
- **Detection**: handler dependencies; `flush`/`beginTransaction`/security
  checks in `src/Domain/`.

---

## CQRS — Command Query Responsibility Segregation

### CQRS-1 — Command-query separation at method level
- **Statement**: a method either performs an action or returns data, not
  both.
- **Source**: V ch. 4, "CQRS" (checked against text); M, CQS principle (unverified); F `CommandQuerySeparation` (unverified).
- **Symptom**: a domain method mutating and returning data.
- **Detection**: non-void business methods that assign state.

### CQRS-2 — Command handlers return no read data
- **Statement**: a command handler reports success by not failing and
  returns `void` by default.
- **Accepted exceptions**: returning the identity of the aggregate it
  created, so the caller can redirect to it or chain on it. Generating the id
  on the caller side remains the preferred way when the caller can do it.
- **Source**: V ch. 14, "Decoupled Service Output" (checked against text): void
  application services are an option, and the sample returns the new id; GY
  (unverified) and UD (unverified) for the void default.
- **Symptom**: a handler returning an entity, a view, a DTO, or any data
  beyond the created aggregate's id.
- **Detection**: return types of `*Handler::__invoke` in `*/Command/`: `void`
  passes; an id VO (or its scalar value) of the aggregate created by that
  handler passes; anything else is a finding.

### CQRS-3 — Queries have no side effects
- **Statement**: asking a question does not change the answer: a query changes
  no state. It dispatches no command *(not from V)*.
- **Source**: V ch. 4, "CQRS" (checked against text), for "no state change"; GY (unverified); F `CQRS` (unverified).
- **Symptom**: `save`, `flush`, `persist` or a command dispatch in a query path.
- **Detection**: grep in `src/Application/*/Query/` and finder
  implementations.

### CQRS-4 — With a read model, reads return data shaped for the view
- **Statement**: where a read model exists, queries return denormalised data
  shaped for their consumer, not aggregates.
- **Accepted exceptions**: without CQRS, the source also allows rendering from
  aggregates (a payload object holding aggregates, a presentation model
  wrapping one).
- **Source**: V ch. 4, "Query Model (or Read Model)" (checked against text); V ch. 14, "Rendering Domain Objects" (checked against text); GY (unverified); UD (unverified).
- **Symptom**: a query of the read side returning an entity; a template calling
  domain methods on a read path that has a read model.
- **Detection**: return types of query handlers; variables passed to `render()`.

### CQRS-5 — The read side bypasses the domain model
- **Statement**: reads do not need aggregate behaviour or invariants; the
  query processor executes simple queries on storage. On a single store, a
  use-case-optimal query is the step short of CQRS.
- **Source**: V ch. 4, "CQRS", "Client and Query Processor" (checked against text); V ch. 12, "Additional Behavior" (checked against text); UD (unverified); GY (unverified); MS (unverified).
- **Symptom**: a list built by loading full aggregates; N+1 loading.
- **Detection**: finder implementations; queries per row.

### CQRS-6 — Apply CQRS where it pays
- **Statement**: CQRS solves a specific view sophistication problem; applied
  to a simple UI it is accidental complexity. Start with synchronous command
  processing; go asynchronous only if scalability demands it. Over-applying
  it is itself a finding.
- **Source**: V ch. 4, "CQRS", "Isn't This Accidental Complexity?" (checked against text); F `CQRS` (unverified); UD (unverified).
- **Symptom**: separate stores, asynchronous projections or eventual
  consistency without a stated need.
- **Detection**: infrastructure of the read side vs requirements stated in
  `DECISIONS.md`.

---

## EVT — Domain Events

### EVT-1 — Events are past-tense facts of the language
- **Statement**: a domain event records something that happened that domain
  experts (or collaborating contexts) care about, named in the past tense in
  the language of the context where it originates.
- **Source**: V ch. 8, "The When and Why of Domain Events", "Modeling Events" (checked against text); ER, "Domain Events" (unverified); VD ch. 5 (unverified).
- **Symptom**: events named as orders (`UpdateStock`) or technical hooks
  (`PostPersist`).
- **Detection**: event class names.

### EVT-2 — The aggregate that changed creates the event
- **Statement**: when an event reflects the outcome of a command on an
  aggregate, the aggregate creates it inside that behaviour method, not the
  handler: publishing from the client leaks domain logic.
- **Accepted exceptions**: events with no aggregate cause (a user-initiated
  occurrence, a process time-out) may be created elsewhere, e.g. by a domain
  service or modeled as their own aggregate.
- **Source**: V ch. 8, "Publishing Events from the Domain Model", "With Aggregate Characteristics" (checked against text); V ch. 1 (checked against text).
- **Symptom**: events created by handlers or listeners guessing what changed.
- **Detection**: event instantiation sites.

### EVT-3 — Reactions across aggregates are asynchronous
- **Statement**: when a change in one aggregate must cause a change in
  another, an event delivered asynchronously (its own transaction) carries
  it. An in-process subscriber runs synchronously in the same transaction:
  it must not modify a second aggregate. Rule of thumb, with the tie-breaker
  and exceptions of AGG-4.
- **Source**: V ch. 8 (checked against text); V ch. 10, "Rule: Use Eventual Consistency Outside the Boundary" (checked against text); EAD part II (unverified).
- **Symptom**: a handler or a synchronous subscriber orchestrating changes on
  other aggregates (a Messenger handler on a synchronous transport counts).
- **Detection**: handlers and subscribers touching several roots (see AGG-4);
  transport of the event messages. The absence of events is not a finding by
  itself; a cross-aggregate reaction without one is.
