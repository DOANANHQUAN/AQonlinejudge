#include <bits/stdc++.h>
#define name "STACKSIM"

using namespace std;

void load()
{
    cin.tie(0)->sync_with_stdio(0);
    if (fopen(name".inp", "r")) {
        freopen(name".inp", "r", stdin);
        freopen(name".out", "w", stdout);
    }
}

int q;

void input()
{
    cin >> q;
}

void solve()
{
    stack<int> st;
    for (int i = 1; i <= q; i++) {
        int x, v;
        cin >> x;
        if (x == 1) {
            cin >> v;
            st.push(v);
        }
        else if (x == 2) {
            if (!st.empty()) st.pop();
        }
        else {
            if (st.empty()) cout << "EMPTY";
            else cout << st.top();
            cout << "\n";
        }
    }
}

int main()
{
    load();
    input();
    solve();
    return 0;
}
