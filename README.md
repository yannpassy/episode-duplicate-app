<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>


## Project

### ℹ️ **Context & info**

---

The main business unit of our application is the concept of “Episode”. An episode is composed by a nested structure of:

- Episode
    - Parts
        - Items
            - Blocks
                - Block Fields
                - Media

As a User, I am not imposed any limits on the number of children of each of these elements, all of them have a One-to-Many relation between a child level and its parent (one Episode can have zero or many Parts, one Part can have zero or many Items, and so on…), which makes Episodes potentially infinite in size.

Naturally there are some actions we allow our users such as Duplicating an Episode, which include duplicating all the instances and models inside. Focusing in this specific flow, explain how you would ideally approach its implementation. 

Please refer to any coding (preferably Laravel) patterns/tools or AWS services that could help you define your solution. Use text code/pseudo-code snippets, diagrams, or whatever other artifacts that can help you explain the solution.

We’ll be paying special attention to:

- Interaction with the database and its efficiency
    - namely transaction usage and control during the process
- How well the solution is explained, and its support material
- Scalability and observability of the solution
- How the solution would potentially affect other users in the platform during the process
- Solution resiliency and failure reaction

Please let us know if there’s any questions we can help clarify, and good luck!


### Assignment Objectives

The focus of the solution is on:
- Efficient and scalable database interaction
- Correct usage of SQL transactions
- Non-blocking UX via asynchronous job processing
- System resiliency and error handling
- Code clarity and maintainability
- Clean Laravel architecture and best practices

Duplication is handled through a queued Laravel Job, ensuring that API requests remain fast and responsive even for very large Episodes.

### Technical Stack

- PHP 8+
- Laravel 10+
- MySQL or PostgreSQL
- Laravel Queue (database driver for now)

Note: No cloud provider (AWS/GCP) has been integrated yet.
However, the system has been designed to extend easily to AWS components such as SQS, S3, EventBridge, and RDS if needed.

### Database Structure
Each entity contains:
- Its own id
- A foreign key to the parent (episode_id, part_id, item_id, block_id)
- Business fields
- Foreign key constraints
- Indexes on FK columns for faster hierarchical loading

Laravel relationships are defined using:
- hasMany
- belongsTo

### Episode Duplication Flow

#### Controller
EpisodeDuplicateController dispatches the job:

```php
DuplicateEpisodeJob::dispatch($episodeId);
```

Returns 202 Accepted immediately to ensure a smooth user experience.

#### Asynchronous Job (DuplicateEpisodeJob)
The job:
- Loads the original Episode with all nested relations
- Opens a transaction
- Recursively duplicates:
    - Episode
    - Parts
    - Items
    - Blocks
    - BlockFields
    - Media
- Commits the transaction if everything succeeds
- Rolls back and logs errors if anything fails

This avoids:
- Partial duplication
- Inconsistent states
- Long blocking requests

#### Performance Considerations
- Uses eager loading (with())
- Uses save() for leaf nodes (BlockFields, Media)
- Uses push() when parent & children are modified together
- Sequential cloning to reduce memory footprint
- Queue-based workflow to avoid timeouts

#### User Experience

The duplication runs in the background.
The client receives an immediate response and can continue using the application.

This design ensures:
- No long-running HTTP requests
- No UI freezes
- Zero impact on other users

### Project Structure
```mathematica
app/
 ├── Http/
 │    └── Controllers/
 │         ├── EpisodeController.php
 │         └── EpisodeDuplicateController.php
 ├── Jobs/
 │    └── DuplicateEpisodeJob.php
 ├── Models/
 │    ├── Episode.php
 │    ├── Part.php
 │    ├── Item.php
 │    ├── Block.php
 │    ├── BlockField.php
 │    └── Media.php
 ```

 ### Testing Strategy for the future

Recommended tests:
- Full duplication of a deep Episode hierarchy
- Duplication of an Episode with no children
- Forced failure → ensure rollback works
- Validate all relations point to the correct cloned objects
- Performance tests for large structures

### Usage (Local Development)
Start the queue worker:
```bash
php artisan queue:work
```

Trigger the duplication:
```bash
POST /episodes/{episode}/duplicate
```