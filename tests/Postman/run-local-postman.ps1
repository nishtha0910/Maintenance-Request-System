$ErrorActionPreference = 'Stop'
$adminEmail = Read-Host 'Enter an existing LOCAL administrator email'
$adminSecret = Read-Host 'Enter its LOCAL administrator password' -AsSecureString
$privateEnvPath = Join-Path ([System.IO.Path]::GetTempPath()) ('newman-' + [guid]::NewGuid().ToString('N') + '.json')
$runTag = [guid]::NewGuid().ToString('N')
$secretPtr = [System.Runtime.InteropServices.Marshal]::SecureStringToBSTR($adminSecret)
try {
    $adminPassword = [System.Runtime.InteropServices.Marshal]::PtrToStringBSTR($secretPtr)
    $values = @{
        base_url='http://localhost/maintenance-request-system'
        admin_email=$adminEmail
        admin_password=$adminPassword
        tenant_email=('newman-' + $runTag + '@example.com')
        tenant_password=([guid]::NewGuid().ToString('N') + '!Aa7')
        search_marker=('newman' + $runTag)
    }
    $envValues = @($values.GetEnumerator() | ForEach-Object { @{key=$_.Key; value=$_.Value; enabled=$true} })
    @{name='Private local test run'; values=$envValues; _postman_variable_scope='environment'} | ConvertTo-Json -Depth 5 | Set-Content -LiteralPath $privateEnvPath -Encoding UTF8
    Write-Host 'Running against localhost only. Creates one test tenant and deletes its test request on a successful run.'
    $oldErrorPreference=$ErrorActionPreference
    $ErrorActionPreference='Continue'
    & npx.cmd --yes newman run (Join-Path $PSScriptRoot 'Maintenance-System-runnable.postman_collection.json') --environment $privateEnvPath --bail --color off 2>&1 | Tee-Object -FilePath (Join-Path $PSScriptRoot 'postman-results.txt')
    $resultCode=$LASTEXITCODE
    $ErrorActionPreference=$oldErrorPreference
    Write-Host ('Newman exit code: ' + $resultCode)
    Write-Host 'Results saved in postman-results.txt. Capture the final summary for the report.'
} finally {
    [System.Runtime.InteropServices.Marshal]::ZeroFreeBSTR($secretPtr)
    $adminPassword=$null
    if (Test-Path -LiteralPath $privateEnvPath) { Remove-Item -LiteralPath $privateEnvPath -Force }
}
