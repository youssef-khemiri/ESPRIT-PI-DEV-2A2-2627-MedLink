I am member 1 of 6 in our MedLink group project (PHP + MySQL on XAMPP). Push my part, tranche 1 (Core: users, home page, shared views, database, 76 files), to GitHub.

Repository: https://github.com/youssef-khemiri/ESPRIT-PI-DEV-2A2-2627-MedLink
Shared branch: integration-finale
My files are in the `files` folder of `tranche-1-socle-utilisateurs` (ask me where I saved it if you cannot find it). The paths inside `files` are the paths from the repository root.

Steps:
1. Check that git is installed and that my GitHub account can push to the repository. Check `git config user.name` and `user.email` are mine.
2. Clone the repository into a new folder (do not reuse an existing project folder).
3. I go first. Make sure `origin/integration-finale` does not exist yet, then run `git switch -c integration-finale origin/main`.
4. On this new branch only, remove the old files with `git rm -r -q .` (our six tranches together are the complete project).
5. Copy everything inside my `files` folder, hidden files included (.gitignore, .htaccess), into the repository root.
6. `git add -A`, check that `git status` shows my 76 files as the content of the branch, commit with the message "Ajout du socle, de la gestion des utilisateurs et de l'accueil", then `git push -u origin integration-finale`.
7. Tell me when the push is done so the other 5 members can start.

Rules: copy the files exactly as they are (do not reformat, fix or delete anything inside them). Never force-push, never touch `main` or anyone else's branch. Never commit `medlink.secrets.php`. If git reports a conflict, a rejected push or a permission error, stop and tell me instead of working around it. Answer me in the language I write to you in.
