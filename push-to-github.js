import { Octokit } from '@octokit/rest'
import fs from 'fs'
import path from 'path'

let connectionSettings;

async function getAccessToken() {
  if (connectionSettings && connectionSettings.settings.expires_at && new Date(connectionSettings.settings.expires_at).getTime() > Date.now()) {
    return connectionSettings.settings.access_token;
  }
  
  const hostname = process.env.REPLIT_CONNECTORS_HOSTNAME
  const xReplitToken = process.env.REPL_IDENTITY 
    ? 'repl ' + process.env.REPL_IDENTITY 
    : process.env.WEB_REPL_RENEWAL 
    ? 'depl ' + process.env.WEB_REPL_RENEWAL 
    : null;

  if (!xReplitToken) {
    throw new Error('X_REPLIT_TOKEN not found for repl/depl');
  }

  connectionSettings = await fetch(
    'https://' + hostname + '/api/v2/connection?include_secrets=true&connector_names=github',
    {
      headers: {
        'Accept': 'application/json',
        'X_REPLIT_TOKEN': xReplitToken
      }
    }
  ).then(res => res.json()).then(data => data.items?.[0]);

  const accessToken = connectionSettings?.settings?.access_token || connectionSettings.settings?.oauth?.credentials?.access_token;

  if (!connectionSettings || !accessToken) {
    throw new Error('GitHub not connected');
  }
  return accessToken;
}

async function getUncachableGitHubClient() {
  const accessToken = await getAccessToken();
  return new Octokit({ auth: accessToken });
}

async function createRepoAndPush() {
  try {
    const octokit = await getUncachableGitHubClient();
    
    // Get authenticated user
    const { data: user } = await octokit.rest.users.getAuthenticated();
    console.log(`Authenticated as: ${user.login}`);
    
    // Create repository
    const repoName = 'chatbot-saas-laravel';
    console.log(`Creating repository: ${repoName}`);
    
    const { data: repo } = await octokit.rest.repos.createForAuthenticatedUser({
      name: repoName,
      description: 'Self-Hosted Chatbot SaaS - Laravel 11 with RAG Pipeline, TypeScript Widget, GDPR Compliance',
      private: false,
      auto_init: false
    });
    
    console.log(`Repository created: ${repo.html_url}`);
    
    // Read gitignore to know what files to exclude
    let gitignorePatterns = [];
    try {
      const gitignoreContent = fs.readFileSync('.gitignore', 'utf-8');
      gitignorePatterns = gitignoreContent.split('\n')
        .map(line => line.trim())
        .filter(line => line && !line.startsWith('#'));
    } catch (e) {
      console.log('No .gitignore found, using default patterns');
      gitignorePatterns = ['node_modules/', 'vendor/', '.env', 'storage/', 'bootstrap/cache/'];
    }
    
    // Function to check if file should be ignored
    const shouldIgnore = (filePath) => {
      return gitignorePatterns.some(pattern => {
        if (pattern.endsWith('/')) {
          return filePath.startsWith(pattern) || filePath.includes('/' + pattern);
        }
        return filePath === pattern || filePath.endsWith('/' + pattern);
      });
    };
    
    // Get all files recursively
    const getAllFiles = (dir, basePath = '') => {
      const files = [];
      const items = fs.readdirSync(dir);
      
      for (const item of items) {
        if (item.startsWith('.git')) continue; // Skip git files
        
        const fullPath = path.join(dir, item);
        const relativePath = path.join(basePath, item).replace(/\\/g, '/');
        
        if (shouldIgnore(relativePath)) {
          console.log(`Ignoring: ${relativePath}`);
          continue;
        }
        
        const stat = fs.statSync(fullPath);
        if (stat.isDirectory()) {
          files.push(...getAllFiles(fullPath, relativePath));
        } else {
          files.push({
            path: relativePath,
            fullPath: fullPath
          });
        }
      }
      return files;
    };
    
    console.log('Collecting files...');
    const files = getAllFiles('.');
    console.log(`Found ${files.length} files to upload`);
    
    // Create blobs for all files
    const blobs = [];
    const maxFilesPerBatch = 50; // GitHub API limits
    
    for (let i = 0; i < files.length; i += maxFilesPerBatch) {
      const batch = files.slice(i, i + maxFilesPerBatch);
      console.log(`Processing batch ${Math.floor(i/maxFilesPerBatch) + 1}/${Math.ceil(files.length/maxFilesPerBatch)}`);
      
      for (const file of batch) {
        try {
          const content = fs.readFileSync(file.fullPath);
          const { data: blob } = await octokit.rest.git.createBlob({
            owner: user.login,
            repo: repoName,
            content: content.toString('base64'),
            encoding: 'base64'
          });
          
          blobs.push({
            path: file.path,
            sha: blob.sha,
            mode: '100644',
            type: 'blob'
          });
          
          console.log(`✓ ${file.path}`);
        } catch (error) {
          console.log(`✗ Failed to upload ${file.path}: ${error.message}`);
        }
      }
    }
    
    console.log(`Successfully uploaded ${blobs.length} files`);
    
    // Create tree
    const { data: tree } = await octokit.rest.git.createTree({
      owner: user.login,
      repo: repoName,
      tree: blobs
    });
    
    // Create commit
    const { data: commit } = await octokit.rest.git.createCommit({
      owner: user.login,
      repo: repoName,
      message: 'Initial commit: Complete Self-Hosted Chatbot SaaS with Laravel 11, RAG Pipeline, TypeScript Widget, and GDPR compliance',
      tree: tree.sha
    });
    
    // Update main branch
    await octokit.rest.git.updateRef({
      owner: user.login,
      repo: repoName,
      ref: 'heads/main',
      sha: commit.sha
    });
    
    console.log('🎉 Successfully pushed to GitHub!');
    console.log(`Repository URL: ${repo.html_url}`);
    console.log(`Clone with: git clone ${repo.clone_url}`);
    
    return repo.html_url;
    
  } catch (error) {
    console.error('Error:', error);
    throw error;
  }
}

// Run the upload
createRepoAndPush().catch(console.error);