#include <bits/stdc++.h>
#define name "DG"

using namespace std;

void load()
{
    cin.tie(0)->sync_with_stdio(0);
    if (fopen(name".inp", "r")) {
        freopen(name".inp", "r", stdin);
        freopen(name".out", "w", stdout);
    }
}

const int MAX = 1e6 + 5;

int n;
pair<int, int> a[MAX * 2];

void input()
{
    cin >> n;
    for (int i = 1; i <= 2 * n; i++) cin >> a[i].first >> a[i].second;
}

void solve()
{
    long long sum = 0;
    vector<long long> b(2 * MAX, 0);
    for (int i = 1; i <= 2 * n; i++) {
        sum += a[i].second;
        b[i] = a[i].first - a[i].second;
    }

    sort(b.begin() + 1, b.begin() + 2 * n + 1, greater<long long>());
    for (int i = 1; i <= n; i++) sum += b[i];

    cout << sum;
}

int main()
{
    load();
    input();
    solve();
    return 0;
}
